<?php
$msg = '';
$error = '';

session_start();
include('../controller/header.php');
if (empty($_SESSION['alogin'])) {
	header('Location: ' . SITE_URL . 'login');
	exit();
}

$randNo = $_SESSION['new_student_id_number'] ?? '';
if ($randNo === '') {
	$randNo = rand(11111, 99999);
	$_SESSION['new_student_id_number'] = $randNo;
}
$reg_no = "MIS/STU/" . $randNo;
$Schoo_House_List = array("RED", "BLUE", "GREEN", "WHITE", "YELLOW");

if (isset($_POST['submit'])) {
	$default_password = $_POST['default_password'] ?? '';
	$required_fields = array('fanme', 'manme', 'lanme', 'gender', 'class', 'dob', 'address', 'state', 'LGA', 'town', 'sport_house');
	$has_required_fields = true;
	foreach ($required_fields as $field) {
		if (!isset($_POST[$field]) || !is_string($_POST[$field]) || trim($_POST[$field]) === '') {
			$has_required_fields = false;
			break;
		}
	}
	$upload = $_FILES['file'] ?? null;
	$upload_error = is_array($upload) ? ($upload['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
	$temp_file = is_array($upload) ? ($upload['tmp_name'] ?? '') : '';

	if (!is_string($default_password) || !ismart_password_is_valid($default_password)) {
		$error = "Default password must be between 8 and 72 characters.";
	} elseif (!$has_required_fields) {
		$error = "Please complete all required student information.";
	} elseif ($upload_error !== UPLOAD_ERR_OK || !is_string($temp_file) || !is_uploaded_file($temp_file)) {
		$error = "Please select a student photo and try again.";
	} else {
		$image_info = getimagesize($temp_file);
		$image_extensions = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp');
		$image_type = is_array($image_info) ? ($image_info['mime'] ?? '') : '';
		$target_dir = __DIR__ . '/../student_passport/';
		if (!isset($image_extensions[$image_type]) || !is_dir($target_dir) || !is_writable($target_dir)) {
			$error = "The selected photo is invalid or could not be saved. Please try another photo.";
		} else {
			$first_name = trim($_POST['fanme']);
			$middle_name = trim($_POST['manme']);
			$last_name = trim($_POST['lanme']);
			$student_name = trim($first_name . ' ' . $middle_name . ' ' . $last_name);
			$email = substr($first_name, 0, 1) . substr($middle_name, 0, 1) . substr($last_name, 0, 1) . $randNo . "@mis.com";
			$new_file_name = $randNo . '-' . bin2hex(random_bytes(4)) . '.' . $image_extensions[$image_type];
			$target_file = $target_dir . $new_file_name;

			if (!move_uploaded_file($temp_file, $target_file)) {
				$error = "The student photo could not be saved. Please try again.";
			} else {
				$insert_data = array(
					'StudentName' => $student_name,
					'RollId' => $reg_no,
					'StudentEmail' => $email,
					'password' => ismart_hash_password($default_password),
					'must_change_password' => 1,
					'photo' => $new_file_name,
					'Gender' => $_POST['gender'],
					'ClassId' => $_POST['class'],
					'DOB' => $_POST['dob'],
					'address' => $_POST['address'],
					'state' => $_POST['state'],
					'LGA' => $_POST['LGA'],
					'town' => $_POST['town'],
					'F_school_name' => isset($_POST['F_school_name']) && is_string($_POST['F_school_name']) ? $_POST['F_school_name'] : '',
					'F_school_address' => isset($_POST['F_school_address']) && is_string($_POST['F_school_address']) ? $_POST['F_school_address'] : '',
					'F_school_date' => isset($_POST['F_school_date']) && is_string($_POST['F_school_date']) && $_POST['F_school_date'] !== '' ? $_POST['F_school_date'] : '0000-00-00',
					'sport_house' => $_POST['sport_house'],
					'Status' => 1
				);
				$insert_student = $iSMartFUN->insertTable("tblstudents", $insert_data);

				if ($insert_student) {
					unset($_SESSION['new_student_id_number']);
					header('Location: ' . SITE_URL . 'admin/add-parent.php?sid=' . (int) $insert_student);
					exit();
				}

				unlink($target_file);
				$error = "Something went wrong. Please try again";
			}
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
        <title>Admin| Student Admission </title>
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
                                    <h2 class="title">Student Admission</h2>
                                
                                </div>
                                
                                <!-- /.col-md-6 text-right -->
                            </div>
                            <!-- /.row -->
                            <div class="row breadcrumb-div">
                                <div class="col-md-6">
                                    <ul class="breadcrumb">
                                        <li><a href="index.php"><i class="fa fa-home"></i> Home</a></li>
                                
                                        <li class="active">Student Admission</li>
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

<input type="text" placeholder="First Name" name="fanme" class="form-control" id="fullanme" required>
</div>
</div>


<div class="col-md-4">
<div class="form-group">
<label for="default" class="control-label">Middle Name</label>

<input type="text" name="manme" placeholder="Middle Name" class="form-control" id="fullanme" required>
</div>
</div>

<div class="col-md-4">
<div class="form-group">
<label for="default" class="control-label">Last Name</label>

<input type="text" name="lanme" class="form-control" placeholder="Last Name" id="fullanme" required>
</div>
</div>

</div>


<div class="row">


<div class="col-md-4">
<div class="form-group">
<label for="default" class="control-label">Reg. No.</label>

<input type="text" name="rollid" class="form-control" id="rollid" value="<?php echo $reg_no;?>" disabled required>

</div>
</div>
<div class="col-md-4">
<div class="form-group">
<label for="default_password" class="control-label">Default Password</label>
<input type="password" name="default_password" class="form-control" id="default_password" minlength="8" maxlength="72" autocomplete="new-password" required>
</div>
</div>

<div class="col-md-4">

<div class="form-group">
<label for="gender" class="control-label">Gender</label>

<select name="gender" class="form-control" id="gender" required="required">
<option value="">Select Gender</option>
<option value="Male">Male</option>
<option value="Female">Female</option>
</select>
</div></div>

</div>
<div class="row">

<div class="col-md-4">
 <div class="form-group">
                                                    <label for="date" class="control-label">Date Of Birth</label>
                <div class='input-group date' id='datetimepicker1'>
                    <input type='text' id="date" name="dob" class="form-control" placeholder="Date Of Birth" required class="form-control" />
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
						    <img src="../images/small_photo.jpg" alt="." class="w-full" id="StudentPhoto">
						    <div class="post-file">
							<i class="fa fa-camera fa-2x"  style="margin:7px;"></i>
							<input name="file" id="image" accept="image/*" type="file" onchange="readURL(this);" required>
							</div>
						   
						    
					
						
						
					</div>
				</div>
</div>

<div class="row">

 <div class="col-md-4 form-group">
              <label for="state" class="control-label">State of Origin</label>
              <select id="state" name="state" class="form-control" data-nigeria-state data-location-api="<?php echo SITE_URL; ?>controller/nigeria-locations.php" required>
                <option value="">Select State</option>
              </select>
            </div>
            <div class="col-md-4 form-group form-last">
              <label for="LGA" class="control-label">Local Govt.</label>
              <select id="LGA" name="LGA" class="form-control" data-nigeria-lga required>
                <option value="">Select Local Government Area</option>
              </select>
              <small class="help-block" data-nigeria-location-status role="status" aria-live="polite"></small>
            </div>
            
            <div class="col-md-4 form-group form-last">
              <label class="control-label">Town.</label>
              <input type="text" name="town" class="form-control" placeholder="Town" required>
            </div>
            
            </div>


<div class="row">
                                                    <div class="col-md-6 form-group">
                                                        <label for="default" class="control-label">Class</label>
                                                        
 <select name="class" class="form-control" id="default" required="required">
<option value="">Select Class</option>
<?php 
$class_list = $iSMartFUN->getTRows("tblclasses");
if($class_list)
{
foreach($class_list as $result)
{   ?>
<option value="<?php echo htmlentities($result->id); ?>"><?php echo htmlentities($result->ClassName); ?>&nbsp; Section-<?php echo htmlentities($result->Section); ?></option>
<?php }} ?>
 </select>  </div>
 
 <div class="col-md-6 form-group1 group-mail">
              <label class="control-label">Sport House</label>
              <select name="sport_house" class="form-control"  id="Sport_House" required="required">
<option value="">Select</option>
<?php foreach($Schoo_House_List as $Schoo_House){
echo "<option value='$Schoo_House'>$Schoo_House</option>";
}
?>
</select>
            </div>
                                                    
                                                    
   <div class="form-group">
<label for="address" class="control-label">Home Address</label>

<textarea rows="5" name="address" class="form-control" required></textarea>

</div>                                                 
 </fieldset>  
 
 <!--
 <fieldset>
   <legend>Former School Details</legend>
 <div class="row">  
   
    <div class="col-md-6 form-group1 group-mail">
              <label class="control-label">Fullname of School</label>
              <input type="text" name="F_school_name" class="form-control"  placeholder="Fullname of School" required>
            </div>
            
            <div class="col-md-4 form-group1 group-mail">
              <label class="control-label">Address</label>
              <input type="text" name="F_school_address" class="form-control"  placeholder="Location" required>
            </div>
            
            <div class="col-md-2 form-group1 group-mail">
              <label class="control-label ">Last Date</label>
              <div class='input-group date' id='datetimepicker2'>
                    <input type='date' id="date" name="F_school_date" class="form-control" required class="form-control" />
                    <span class="input-group-addon">
                        <span class="glyphicon glyphicon-calendar"></span>
                    </span>
                </div>
            </div>
   
   </div>
   
   </fieldset>   -->  
                                               
                                                    

                                                    
                                                    <div class="form-group">
                                                        <div class="col-sm-10">
                                                            <button type="submit" name="submit" class="btn btn-primary">Add</button>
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
        <script src="js/main.js"></script>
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
