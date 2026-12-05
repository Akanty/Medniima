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
$stid=intval($_GET['stid']);
$query = $db->query("SELECT tblstudents.*,tblclasses.ClassName,tblclasses.Section from tblstudents join tblclasses on tblclasses.id=tblstudents.ClassId where tblstudents.StudentId='$stid'");

if($query->num_rows > 0){
$student_results = $query->fetch_object();
$student_name = explode(" ",$student_results->StudentName);
		
		
if(isset($_POST['submit']))
{
	$requiredFields = array('fname', 'mname', 'lname', 'gender', 'class', 'dob', 'address', 'state', 'LGA', 'town', 'F_school_name', 'F_school_address', 'F_school_date', 'status', 'parent_id');
	foreach ($requiredFields as $field) {
		if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
			$error = 'Please complete all student information fields.';
			break;
		}
	}

	if ($error === '' && (!ctype_digit($_POST['class']) || (int) $_POST['class'] < 1 || !ctype_digit($_POST['parent_id']) || (int) $_POST['parent_id'] < 1 || !in_array($_POST['status'], array('0', '1'), true) || !in_array($_POST['gender'], array('Male', 'Female'), true))) {
		$error = 'Please provide valid class, parent, gender, and account status values.';
	}

	$photo = $student_results->photo;
	$newPhotoPath = null;
	if ($error === '' && isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
		if ($_FILES['file']['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES['file']['tmp_name'])) {
			$error = 'The student photo could not be uploaded. Please try again.';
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
				$error = 'Please upload a JPEG, PNG, GIF, or WebP student photo.';
			} else {
				$photo = $stid . '-' . bin2hex(random_bytes(8)) . '.' . $allowedImageTypes[$mimeType];
				$newPhotoPath = __DIR__ . '/../student_passport/' . $photo;
				if (!move_uploaded_file($_FILES['file']['tmp_name'], $newPhotoPath)) {
					$error = 'The student photo could not be saved. Please try again.';
					$newPhotoPath = null;
				}
			}
		}
	}

	if ($error === '') {
		$gender = $_POST['gender'];
		$classid = (int) $_POST['class'];
		$parent_id = (int) $_POST['parent_id'];
		$dob = $_POST['dob'];
		$address = $_POST['address'];
		$state = $_POST['state'];
		$LGA = $_POST['LGA'];
		$town = $_POST['town'];
		$F_school_name = $_POST['F_school_name'];
		$F_school_date = $_POST['F_school_date'];
		$F_school_address = $_POST['F_school_address'];
		$status = $_POST['status'];

		$update_condition = array('StudentId' => $stid);
		$UpdateData = array(
			'StudentName' => trim($_POST['fname'] . ' ' . $_POST['mname'] . ' ' . $_POST['lname']),
			'Gender' => $gender,
			'parent_id' => $parent_id,
			'ClassId' => $classid,
			'DOB' => $dob,
			'address' => $address,
			'state' => $state,
			'LGA' => $LGA,
			'town' => $town,
			'F_school_name' => $F_school_name,
			'F_school_address' => $F_school_address,
			'F_school_date' => $F_school_date,
			'Status' => $status,
			'photo' => $photo
		);

		try {
			$db->begin_transaction();
			$UpdateStudent = $iSMartFUN->UpdateTable('tblstudents', $UpdateData, $update_condition);
			if ($UpdateStudent && $iSMartFUN->syncParentChildren()) {
				$UpdateStudent = $db->commit();
			} else {
				$db->rollback();
				$UpdateStudent = false;
			}
		} catch (mysqli_sql_exception $exception) {
			$db->rollback();
			error_log('Unable to update student information: ' . $exception->getMessage());
			$UpdateStudent = false;
		}

		if ($UpdateStudent) {
			$msg = 'Student Information Update successfully';
			foreach ($UpdateData as $field => $value) {
				$student_results->$field = $value;
			}
			$student_name = explode(' ', $student_results->StudentName);
		} else {
			if ($newPhotoPath !== null && is_file($newPhotoPath)) {
				unlink($newPhotoPath);
			}
			$error = 'Unable to update student information. Please try again.';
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
        <title>Admin| Edit Student Profile </title>
        <?php include('includes/css.html');?>
    </head>
    <body class="top-navbar-fixed">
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
                                    <h2 class="title">Edit Student Profile</h2>
                                
                                </div>
                                
                                <!-- /.col-md-6 text-right -->
                            </div>
                            <!-- /.row -->
                            <div class="row breadcrumb-div">
                                <div class="col-md-6">
                                    <ul class="breadcrumb">
                                        <li><a href="index.php"><i class="fa fa-home"></i> Home</a></li>
                                
                                        <li class="active">Edit Student Profile</li>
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
                                                    <h5>Fill the Student info</h5>
                                                </div>
                                            </div>
                                            <div class="panel-body">
<?php if($msg){?>
<div class="alert alert-success left-icon-alert" role="alert">
 <strong>Well done!</strong><?php echo htmlentities($msg); ?>
 </div><?php } 
else if($error){?>
    <div class="alert alert-danger left-icon-alert" role="alert">
                                            <strong>Oh snap!</strong> <?php echo htmlentities($error); ?>
                                        </div>
                                        <?php } ?>
   
                                                <form action="" method="post" enctype="multipart/form-data">
<fieldset>
   <legend>Student Info</legend>
<div class="row">
<div class="col-md-10">

<div class="row">
<div class="col-md-4">
<div class="form-group">
<label for="default" class="control-label">First Name</label>

<input type="text" placeholder="First Name" name="fname" value="<?php echo htmlentities($student_name[0]);?>" class="form-control" id="fullanme" required>
</div>
</div>


<div class="col-md-4">
<div class="form-group">
<label for="default" class="control-label">Middle Name</label>

<input type="text" name="mname" placeholder="Middle Name" value="<?php echo htmlentities($student_name[1]);?>" class="form-control" id="fullanme" required>
</div>
</div>

<div class="col-md-4">
<div class="form-group">
<label for="default" class="control-label">Last Name</label>

<input type="text" name="lname" class="form-control" value="<?php echo htmlentities($student_name[2]);?>" placeholder="Last Name" id="fullanme" required>
</div>
</div>

</div>


<div class="row">


<div class="col-md-4">
<div class="form-group">
<label for="default" class="control-label">Reg. No.</label>

<input type="text" name="rollid" class="form-control" id="rollid" value="<?php echo htmlentities($student_results->RollId);?>" disabled required>

</div>
</div>

<div class="col-md-4">

<div class="form-group">
<label for="gender" class="control-label">Gender</label>

<select name="gender" class="form-control" id="gender" required="required">
<?php  
$gndr=$student_results->Gender;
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
                                                    <label for="date" class="control-label">Date Of Birth</label>
                <div class='input-group date' id='datetimepicker1'>
                    <input type='text' id="date" name="dob" value="<?php echo htmlentities($student_results->DOB);?>" class="form-control" placeholder="Date Of Birth" required class="form-control" />
                    <span class="input-group-addon">
                        <span class="glyphicon glyphicon-calendar"></span>
                    </span>
                </div>
            </div>
</div>


</div>


</div>

<div class="col-md-2">
					
						<div class="item dark">
						    <img src="<?php echo SITE_URL."student_passport/".$student_results->photo;?>" alt="." class="w-full" id="StudentPhoto">
						    <div class="post-file">
							<i class="fa fa-camera fa-2x"  style="margin:7px;"></i>
							<input name="file" id="image" accept="image/*" type="file" onchange="readURL(this);">
							</div>
						   
						    
					
						
						
					</div>
				</div>
</div>



<div class="row">
                                                    
<div class="col-md-4 form-group">
<label for="default" class="control-label">Class</label>
                                                        
 <select name="class" class="form-control" id="default" required="required">
<option value="">Select Class</option>
<?php 
$class_list = $iSMartFUN->getTRows("tblclasses");
if($class_list)
{
foreach($class_list as $result)
{ if($result->id == $student_results->ClassId){ ?>

<option value="<?php echo htmlentities($result->id); ?>" selected><?php echo htmlentities($result->ClassName); ?>&nbsp; Section-<?php echo htmlentities($result->Section); ?></option>

<?php }else{?>
<option value="<?php echo htmlentities($result->id); ?>"><?php echo htmlentities($result->ClassName); ?>&nbsp; Section-<?php echo htmlentities($result->Section); ?></option>
<?php }}} ?>
 </select>
</div>
      
      
<div class="col-md-4 form-group">
<label for="default" class="control-label">Parent</label>
                                                        
 <select name="parent_id" class="form-control" id="default" required="required">
<option value="">Select Parent</option>
<?php 
$parent_list = $iSMartFUN->getTRows("tblparent");
if($parent_list)
{
foreach($parent_list as $parent_list_result)
{  
if($parent_list_result->id == $student_results->parent_id){?>
	<option value="<?php echo htmlentities($parent_list_result->id); ?>" selected><?php echo htmlentities($parent_list_result->fullname); ?></option>
<?php }else{?>
<option value="<?php echo htmlentities($parent_list_result->id); ?>"><?php echo htmlentities($parent_list_result->fullname); ?></option>
<?php }}} ?>
 </select>
</div>
      
      <div class="col-md-4 form-group form-last">
              <label class="control-label">Account Status</label>
              <select name="status" class="form-control" id="status" required="required">
<?php  
$str=$student_results->Status;
if($str=="1")
{
?>
<option value="1" selected>Active</option>
<option value="0">Block</option>
<?php }else{ ?>
<option value="0" selected>Block</option>
<option value="1">Active</option>
<?php }?>

</select>
            </div>
            </div>




<div class="row">

 <div class="col-md-4 form-group">
              <label for="state" class="control-label">State of Origin</label>
              <select id="state" name="state" class="form-control" data-nigeria-state data-location-api="<?php echo SITE_URL; ?>controller/nigeria-locations.php" required>
                <option value="">Select State</option>
                <?php if (!empty($student_results->state)) { $savedState = (string) $student_results->state; ?>
                <option value="<?php echo htmlentities($savedState, ENT_QUOTES, 'UTF-8'); ?>" selected><?php echo htmlentities($savedState, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php } ?>
              </select>
            </div>
            <div class="col-md-4 form-group form-last">
              <label for="LGA" class="control-label">Local Govt.</label>
              <select id="LGA" name="LGA" class="form-control" data-nigeria-lga required>
                <option value="">Select Local Government Area</option>
                <?php if (!empty($student_results->LGA)) { $savedLga = (string) $student_results->LGA; ?>
                <option value="<?php echo htmlentities($savedLga, ENT_QUOTES, 'UTF-8'); ?>" selected><?php echo htmlentities($savedLga, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php } ?>
              </select>
              <small class="help-block" data-nigeria-location-status role="status" aria-live="polite"></small>
            </div>
            
            <div class="col-md-4 form-group form-last">
              <label class="control-label">Town.</label>
              <input type="text" name="town" class="form-control" value="<?php echo htmlentities($student_results->town);?>" placeholder="Town" required>
            </div>
            
            </div>



                                                    
                                                    
   <div class="form-group">
<label for="address" class="control-label">Home Address</label>

<textarea rows="5" name="address" class="form-control" required><?php echo htmlentities($student_results->address);?></textarea>

</div>                                                 
 </fieldset>  
 
 
 <fieldset>
   <legend>Former School Details</legend>
 <div class="row">  
   
    <div class="col-md-6 form-group1 group-mail">
              <label class="control-label">Fullname of School</label>
              <input type="text" name="F_school_name" class="form-control" value="<?php echo htmlentities($student_results->F_school_name);?>"  placeholder="Fullname of School" required>
            </div>
            
            <div class="col-md-4 form-group1 group-mail">
              <label class="control-label">Address</label>
              <input type="text" name="F_school_address" value="<?php echo htmlentities($student_results->F_school_address);?>" class="form-control"  placeholder="Location" required>
            </div>
            
            <div class="col-md-2 form-group1 group-mail">
              <label for="F_school_date" class="control-label">Last Date</label>
              <input type="date" id="F_school_date" name="F_school_date" value="<?php echo htmlentities($student_results->F_school_date);?>" class="form-control" required />
            </div>
   
   </div>
   
   </fieldset>     
                                               
                                                    

                                                    
                                                    <div class="form-group">
                                                        <div class="col-sm-10">
                                                            <button type="submit" name="submit" class="btn btn-primary">Update Profile</button>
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
        <script src="js/main.js"></script>
<script type="text/javascript">
            $(function () {
				
				$('#datetimepicker1').datetimepicker({
                viewMode: 'years',
                format: 'YYYY/MM/DD'
				
            });
			


			    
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
        
        
        <script src="js/nigeria-state-lga.js"></script>
    </body>
</html>
<?php }else{
	echo "student not found";
	
}}?>
