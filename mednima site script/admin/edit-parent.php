<?php
$msg = '';
$error = '';

session_start();
//error_reporting(0);
include('../controller/header.php');
if (empty($_SESSION['alogin']))
    {   
   $login_url=''.SITE_URL.'login';   
    header("Location: $login_url"); 
    }
    else{

//check if parent already exist
	$pid=intval($_GET['pid']);
	$parent_condtion['where'] = array('id' => $pid);
	$parent_condtion['return_type'] = 'single'; 
	$parent_query = $iSMartFUN->getTRows("tblparent",$parent_condtion);
	$children_in = array();
	$children_result = $db->query('SELECT `StudentId` FROM `tblstudents` WHERE `parent_id` = ' . $pid);
	if ($children_result) {
		while ($child = $children_result->fetch_assoc()) {
			$children_in[] = (int) $child['StudentId'];
		}
	}
	
	$pta_post_detail = null;
	$parent_name = explode(" ",$parent_query->fullname);

if($parent_query){


if(isset($_POST['submit']))
{
	$requiredFields = array('fanme', 'lanme', 'title', 'email', 'phone', 'gender', 'occupation', 'address', 'state', 'LGA', 'town', 'school_ref', 'pta_exco');
	foreach ($requiredFields as $field) {
		if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
			$error = 'Please complete all parent information fields.';
			break;
		}
	}

	$children_id = isset($_POST['children_id']) && is_array($_POST['children_id']) ? $_POST['children_id'] : array();
	$pta_exco_post = isset($_POST['pta_exco_post']) && is_string($_POST['pta_exco_post']) ? $_POST['pta_exco_post'] : '';
	$status = isset($_POST['status']) && is_string($_POST['status']) ? $_POST['status'] : $parent_query->status;
	if ($error === '' && (!in_array($_POST['pta_exco'], array('0', '1'), true) || !in_array($status, array('0', '1'), true) || !in_array($_POST['gender'], array('Male', 'Female'), true) || !in_array($_POST['school_ref'], array('1', '2'), true))) {
		$error = 'Please provide valid parent, school, gender, and account status values.';
	}
	if ($error === '' && $_POST['pta_exco'] === '1' && trim($pta_exco_post) === '') {
		$error = "Please enter the parent's PTA position.";
	}

	$photo = $parent_query->p_photo;
	$newPhotoPath = null;
	if ($error === '' && isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
		if ($_FILES['file']['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES['file']['tmp_name'])) {
			$error = 'The parent photo could not be uploaded. Please try again.';
		} else {
			$imageInfo = new finfo(FILEINFO_MIME_TYPE);
			$mimeType = $imageInfo->file($_FILES['file']['tmp_name']);
			$allowedImageTypes = array(
				'image/jpeg' => 'jpg',
				'image/png' => 'png',
				'image/gif' => 'gif',
				'image/webp' => 'webp'
			);
			if (!isset($allowedImageTypes[$mimeType])) {
				$error = 'Please upload a JPEG, PNG, GIF, or WebP parent photo.';
			} else {
				$photo = $pid . '-' . bin2hex(random_bytes(8)) . '.' . $allowedImageTypes[$mimeType];
				$newPhotoPath = __DIR__ . '/../parent_passport/' . $photo;
				if (!move_uploaded_file($_FILES['file']['tmp_name'], $newPhotoPath)) {
					$error = 'The parent photo could not be saved. Please try again.';
					$newPhotoPath = null;
				}
			}
		}
	}

	if ($error === '') {
		$parentname = trim($_POST['fanme'] . ' ' . $_POST['lanme']);
		$update_condition = array('id' => $pid);
		$UpdateData = array(
			'title' => $_POST['title'],
			'fullname' => $parentname,
			'email' => $_POST['email'],
			'phone' => $_POST['phone'],
			'occupation' => $_POST['occupation'],
			'gender' => $_POST['gender'],
			'address' => $_POST['address'],
			'state' => $_POST['state'],
			'LGA' => $_POST['LGA'],
			'town' => $_POST['town'],
			'school_ref' => $_POST['school_ref'],
			'pta_exco' => $_POST['pta_exco'],
			'status' => $status,
			'p_photo' => $photo
		);

		$UpdateParent = $iSMartFUN->UpdateTable('tblparent', $UpdateData, $update_condition);
		$UpdateChildren = $UpdateParent && $iSMartFUN->assignParentChildren($pid, $children_id);
		$ptaSaved = $UpdateChildren;
		$hasPtaPost = false;
		if ($ptaSaved) {
			try {
				$ptaQuery = $db->prepare('SELECT `parent_id` FROM `tblpta_excos` WHERE `parent_id` = ? LIMIT 1');
				if (!$ptaQuery) {
					throw new RuntimeException('Unable to prepare PTA record lookup: ' . $db->error);
				}
				$ptaQuery->bind_param('i', $pid);
				$ptaQuery->execute();
				$ptaQuery->store_result();
				$hasPtaPost = $ptaQuery->num_rows > 0;
				$ptaQuery->close();

				if ($_POST['pta_exco'] === '0' && $hasPtaPost) {
					$ptaStatement = $db->prepare('DELETE FROM `tblpta_excos` WHERE `parent_id` = ?');
					if (!$ptaStatement || !$ptaStatement->bind_param('i', $pid) || !$ptaStatement->execute()) {
						throw new RuntimeException('Unable to remove PTA record: ' . $db->error);
					}
				} elseif ($_POST['pta_exco'] === '1') {
					if ($hasPtaPost) {
						$ptaStatement = $db->prepare('UPDATE `tblpta_excos` SET `post` = ? WHERE `parent_id` = ?');
						$ptaSaved = $ptaStatement && $ptaStatement->bind_param('si', $pta_exco_post, $pid) && $ptaStatement->execute();
					} else {
						$ptaStatement = $db->prepare('INSERT INTO `tblpta_excos` (`parent_id`, `post`) VALUES (?, ?)');
						$ptaSaved = $ptaStatement && $ptaStatement->bind_param('is', $pid, $pta_exco_post) && $ptaStatement->execute();
					}
					if (!$ptaSaved) {
						throw new RuntimeException('Unable to save PTA record: ' . $db->error);
					}
				}
				if (isset($ptaStatement)) {
					$ptaStatement->close();
				}
			} catch (mysqli_sql_exception $exception) {
				error_log('Unable to update parent PTA information: ' . $exception->getMessage());
				$ptaSaved = false;
			} catch (RuntimeException $exception) {
				error_log($exception->getMessage());
				$ptaSaved = false;
			}
		}

		if ($ptaSaved) {
			$msg = 'Parent Info Updated successfully';
			foreach ($UpdateData as $field => $value) {
				$parent_query->$field = $value;
			}
			$parent_query->Gender = $parent_query->gender;
			$parent_name = explode(' ', $parent_query->fullname);
			$children_in = array_map('intval', $children_id);
		} else {
			if (!$UpdateParent && $newPhotoPath !== null && is_file($newPhotoPath)) {
				unlink($newPhotoPath);
			}
			error_log('Unable to update parent information or related records: ' . $db->error);
			$error = 'Unable to update parent information. Please try again.';
		}
	}
}

?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
    	<meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Admin| Edit Parent Info </title>
        <?php include('includes/css.html');?>
    
        
      

    </head>
    <body class="top-navbar-fixed" onLoad="">
        <div class="main-wrapper">

            <!-- ========== TOP NAVBAR ========== -->
  <?php include('includes/topbar.php');?> 
            <!-- ========== WRAPPER FOR BOTH SIDEBARS & MAIN CONTENT ========== -->
            <div class="content-wrapper">
                <div class="content-container">

                    <!-- ========== LEFT SIDEBAR ========== -->
                   <?php include('includes/leftbar.php');?>  
                    <!-- /.left-sidebar -->

                    <div class="main-page">

                     <div class="container-fluid">
                            <div class="row page-title-div">
                                <div class="col-md-6">
                                    <h2 class="title">Edit Parent Info</h2>
                                
                                </div>
                                
                                <!-- /.col-md-6 text-right -->
                            </div>
                            <!-- /.row -->
                            <div class="row breadcrumb-div">
                                <div class="col-md-6">
                                    <ul class="breadcrumb">
                                        <li><a href="index.php"><i class="fa fa-home"></i> Home</a></li>
                                <li>Parent</li>
                                        <li class="active">Edit Parent Info</li>
                                    </ul>
                                </div>
                             
                            </div>
                            <!-- /.row -->
                        </div>
                        <div class="container-fluid">
                           
                        <div class="row">
                                    <div class="col-md-12">
                                        <div class="panel">
                                            <div class="panel-heading">
                                                <div class="panel-title">
                                                    <h5>Parent info</h5>
                                                </div>
                                            </div>
                                            <div class="panel-body">
<?php if($msg){?>
<div class="alert alert-success left-icon-alert" role="alert">
 <strong>Well done!</strong><?php echo htmlentities($msg); ?>
 </div><?php } 
else if($error){?>
    <div class="alert alert-danger left-icon-alert" role="alert">
                                            <strong>Oh snap!</strong> <?php echo $error; ?>
                                        </div>
                                        <?php } ?>
   
                                                <form action="" method="post" enctype="multipart/form-data">
<fieldset>
   <legend>Parent Info</legend>

<div class="row">
<div class="col-md-4">
<div class="form-group">
<label for="default" class="control-label">Title</label>

<select name="title" class="form-control" id="title" required="required">

<?php 
$Parent_title = array("Mr","Mrs","Alh","Hajia","Mal","Cheif","Doc",);
foreach($Parent_title as $Parent_t){
if($parent_query->title == $Parent_t){
?>
<option value="<?php echo $Parent_t;?>" selected><?php echo $Parent_t;?></option>
<?php }else{?>
<option value="<?php echo $Parent_t;?>"><?php echo $Parent_t;?></option>
<?php }}?>

</select>
</div>
</div>


<div class="col-md-4">
<div class="form-group">
<label for="default" class="control-label">First Name</label>

<input type="text" name="fanme" placeholder="First Name" value="<?php echo htmlentities(ucwords($parent_name[0]));?>" class="form-control" id="fullanme" required>
</div>
</div>

<div class="col-md-4">
<div class="form-group">
<label for="default" class="control-label">Last Name</label>

<input type="text" name="lanme" class="form-control" value="<?php echo htmlentities(ucwords($parent_name[1]));?>" placeholder="Last Name" id="fullanme" required>
</div>
</div>

</div>

<div class="row">
<div class="col-md-4 form-group">
<label for="parent-photo" class="control-label">Parent Photo</label>
<div><img src="<?php echo !empty($parent_query->p_photo) ? SITE_URL . 'parent_passport/' . rawurlencode($parent_query->p_photo) : SITE_URL . 'images/am.png'; ?>" alt="Parent photo" width="120" height="120" id="StudentPhoto"></div>
<input name="file" id="parent-photo" accept="image/*" type="file" onchange="readURL(this);">
</div>
</div>


<div class="row">


<div class="col-md-4">
<div class="form-group">
<label for="default" class="control-label">Parent No.</label>

<input type="text" name="username" class="form-control" id="username" value="<?php echo htmlentities($parent_query->username);?>" disabled required>

</div>
</div>

<div class="col-md-4">

<div class="form-group">
<label for="gender" class="control-label">Gender</label>

<select name="gender" class="form-control" id="gender" required="required">
<?php  
$gndr=$parent_query->gender;
if($gndr=="Male")
{
?>
<option value="Male" selected>Male</option>
<option value="Female">Female</option>
<?php }else{ ?>
<option value="Female" selected>Female</option>
<option value="Male">Male</option>
<?php }?>
</select>
</div></div>


<div class="col-md-4">
 <div class="form-group">
                                                    <label for="Occupation"  class="control-label">Occupation</label>
                <input type="text" value="<?php echo htmlentities($parent_query->occupation);?>" name="occupation" class="form-control" placeholder="Occupation" id="Occupation" required>
            </div>
</div>


</div>



<div class="row">

 <div class="col-md-4 form-group">
              <label class="control-label">Phone Number</label>
              <input type="text" name="phone" class="form-control" value="<?php echo htmlentities($parent_query->phone);?>" placeholder="Phone Number" required>
            </div>
            <div class="col-md-4 form-group form-last">
              <label class="control-label">Email</label>
              <input type="text" name="email" class="form-control" value="<?php echo htmlentities($parent_query->email);?>" placeholder="Parent Email Address" required>
            </div>
   
   
   
            
            <div class="col-md-4 form-group form-last">
              <label for="pta_exco" class="control-label">Part Of PTA Exco?</label>
              <select name="pta_exco" class="form-control pta_exco" id="pta_exco" onChange="getPTAPost(this.value);" required="required">
<?php  
$pta_exco=$parent_query->pta_exco;
if($pta_exco=="1")
{
$pta_list_condtion['where'] = array('parent_id' => $pid);
$pta_list_condtion['return_type'] = 'single'; 
$pta_post_detail = $iSMartFUN->getTRows("tblpta_excos",$pta_list_condtion);
?>
<option value="1" selected>Yes</option>
<option value="0">No</option>
<?php }else{ ?>
<option value="0" selected>No</option>
<option value="1">Yes</option>
<?php }?>
</select>
            </div>
            
            
            <div  id="reslt"></div>
            
            </div>





<div class="row">

 <div class="col-md-4 form-group">
              <label for="state" class="control-label">State of Origin</label>
              <select id="state" name="state" class="form-control" data-nigeria-state data-location-api="<?php echo SITE_URL; ?>controller/nigeria-locations.php" required>
                <option value="">Select State</option>
                <?php if (!empty($parent_query->state)) { $savedState = (string) $parent_query->state; ?>
                <option value="<?php echo htmlentities($savedState, ENT_QUOTES, 'UTF-8'); ?>" selected><?php echo htmlentities($savedState, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php } ?>
              </select>
            </div>
            <div class="col-md-4 form-group form-last">
              <label for="LGA" class="control-label">Local Govt.</label>
              <select id="LGA" name="LGA" class="form-control" data-nigeria-lga required>
                <option value="">Select Local Government Area</option>
                <?php if (!empty($parent_query->LGA)) { $savedLga = (string) $parent_query->LGA; ?>
                <option value="<?php echo htmlentities($savedLga, ENT_QUOTES, 'UTF-8'); ?>" selected><?php echo htmlentities($savedLga, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php } ?>
              </select>
              <small class="help-block" data-nigeria-location-status role="status" aria-live="polite"></small>
            </div>
            
            <div class="col-md-4 form-group form-last">
              <label class="control-label">Town</label>
              <input type="text" name="town" class="form-control" value="<?php echo htmlentities($parent_query->town);?>" placeholder="Town" required>
            </div>
            
            </div>


<div class="row">
                                                   
                                                    
   <div class="form-group">
<label for="address" class="control-label">Home Address</label>

<textarea rows="5" name="address" class="form-control" required><?php echo htmlentities($parent_query->address);?></textarea>

</div>                                                 
 </fieldset>  
 
 
 <fieldset>
   <legend>School References</legend>
 <div class="row">  
   
    <div class="col-md-6 form-group1 group-mail">
              <label class="control-label">School Branch</label>
              <select name="school_ref" class="form-control"  id="school_ref" required="required">
<option value="">Select</option>

<?php  
$school_ref=$parent_query->school_ref;
if($school_ref=="1")
{
?>
<option value="1" selected>M.I.S Badawa Layout Branch</option>
<option value="2">M.I.S Kawo Lambu Branch</option>
<?php }else{ ?>
<option value="2" selected>M.I.S Kawo Lambu Branch</option>
<option value="1">M.I.S Badawa Layout Branch</option>
<?php }?>
</select>
            </div>
            
            <div class="col-md-6 form-group1 group-mail">
              <label class="control-label">Children In School</label>
             <select class="form-control select2" multiple="multiple" name="children_id[]" data-placeholder="Select Children" style="width: 100%;">
                  <?php 
$student_list = $iSMartFUN->getTRows("tblstudents");
if($student_list)
{
	
foreach($student_list as $result)
{ 
$class_list_condtion['where'] = array('id' => $result->ClassId);
$class_list_condtion['return_type'] = 'single'; 
$class_detail = $iSMartFUN->getTRows("tblclasses",$class_list_condtion);
if(in_array((int) $result->StudentId, $children_in, true)) {
  ?>

<option value="<?php echo htmlentities($result->StudentId); ?>" selected><?php echo htmlentities($result->StudentName); ?> - &nbsp;<?php echo htmlentities($class_detail->ClassName); ?> </option>

<?php }else{?>


<option value="<?php echo htmlentities($result->StudentId); ?>"><?php echo htmlentities($result->StudentName); ?> - &nbsp;<?php echo htmlentities($class_detail->ClassName); ?></option>
<?php }}} ?>
                </select>
            </div>
            
            
   
   </div>
   
   </fieldset>     
                                               
                                                    

                                                    
                                                    <div class="form-group">
                                                        <div class="col-sm-10">
                                                            <button type="submit" name="submit" class="btn btn-primary">Update Parent Info</button>
                                                        </div>
                                                    </div>
                                                </form>

                                            </div>
                                        </div>
                                    </div>
                                    <!-- /.col-md-12 -->
                                </div>
                    </div>
                </div>
                <!-- /.content-container -->
            </div>
            <!-- /.content-wrapper -->
        </div>
        <!-- /.main-wrapper -->
        <script src="js/jquery/jquery-2.2.4.min.js"></script>
        <script src="js/bootstrap/bootstrap.min.js"></script>
        <script src="js/pace/pace.min.js"></script>
        <script src="js/lobipanel/lobipanel.min.js"></script>
        <script src="js/iscroll/iscroll.js"></script>
        <script src="js/prism/prism.js"></script>
        <script src="js/select2/select2.min.js"></script>
        <script>
            $(function($) {
                $(".js-states").select2();
                $(".js-states-limit").select2({
                    maximumSelectionLength: 2
                });
                $(".js-states-hide").select2({
                    minimumResultsForSearch: Infinity
                });
            });
        </script>
        
        
			<script src="//cdnjs.cloudflare.com/ajax/libs/moment.js/2.9.0/moment-with-locales.js"></script>
            <script src="https://cdn.jsdelivr.net/npm/eonasdan-bootstrap-datetimepicker@4.17.47/build/js/bootstrap-datetimepicker.min.js"></script>
   <script src="<?php echo SITE_URL;?>css/select2/select2.full.min.js"></script>
        <script src="js/main.js"></script>
<script type="text/javascript">
            $(function () {
				
				$('#datetimepicker1').datetimepicker({
                viewMode: 'years',
                format: 'YYYY/MM/DD'
				
            });
			


$('#datetimepicker2').datetimepicker({
                viewMode: 'years',
                format: 'YYYY/MM/DD'
				
            });

$(".select2").select2();
			    
            });
			
			
        </script>
        
         <script>
     function readURL(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();

                reader.onload = function (e) {
                    $('#StudentPhoto')
                        .attr('src', e.target.result)
                        .width(150)
                        .height(150);
                };

                reader.readAsDataURL(input.files[0]);
            }
        }
</script>
     <script>
function getPTAPost(val) {
	var pta_exco=$(".pta_exco").val();
	var input ='<div class="col-md-4 form-group"><label for="pta_exco_post" class="control-label">Post Held in PTA </label><input type="text" name="pta_exco_post" class="form-control" value="<?php echo isset($pta_post_detail->post) ? htmlentities($pta_post_detail->post, ENT_QUOTES, 'UTF-8') : '';?>" placeholder="Enter Parent Post In PTA meeting" required></div>';
	if(pta_exco == 1){
        $("#reslt").html(input);
	}else{
		$("#reslt").html("");
	}
    
}
</script>     
    
    <script>
function PTAPost() {
	var pta_exco = <?php echo $parent_query->pta_exco;?>;
	var input ='<div class="col-md-4 form-group"><label for="pta_exco_post" class="control-label">Post Held in PTA </label><input type="text" name="pta_exco_post" class="form-control" value="<?php echo isset($pta_post_detail->post) ? htmlentities($pta_post_detail->post, ENT_QUOTES, 'UTF-8') : '';?>" placeholder="Enter Parent Post In PTA meeting" required></div>';
	if(pta_exco == 1){
        $("#reslt").html(input);
	}else{
		$("#reslt").html("");
	}
    
}
PTAPost();
</script>  
        
        
        <script src="js/nigeria-state-lga.js"></script>
    </body>
</html>
<?php }else{
echo "parent not found";	
	
}} ?>
