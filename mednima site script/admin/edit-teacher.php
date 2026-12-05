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
		
$tid=intval($_GET['tid']);
$query = $db->query("SELECT tblteacher.*,tblclasses.ClassName,tblclasses.Section from tblteacher join tblclasses on tblclasses.id=tblteacher.classid where tblteacher.id='$tid'");
if($query->num_rows > 0){
	$teacher_results = $query->fetch_object();
	$teacher_SUbjecs = explode(",", $teacher_results->subject_taken);

	if (isset($_POST['submit'])) {
		$requiredFields = array('fullanme', 'email', 'phone', 'gender', 'class', 'dob', 'address', 'employdate', 'salary', 'status', 'decipline');
		foreach ($requiredFields as $field) {
			if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
				$error = 'Please complete all teacher information fields.';
				break;
			}
		}

		$subjectIds = isset($_POST['subject_to_id']) && is_array($_POST['subject_to_id']) ? $_POST['subject_to_id'] : array();
		$validSubjectIds = array();
		foreach ($subjectIds as $subjectId) {
			if ((!is_string($subjectId) && !is_int($subjectId)) || !ctype_digit((string) $subjectId) || (int) $subjectId < 1) {
				$error = 'Please select valid subjects.';
				break;
			}
			$validSubjectIds[] = (int) $subjectId;
		}

		if ($error === '' && (!ctype_digit($_POST['class']) || (int) $_POST['class'] < 1 || !ctype_digit($_POST['salary']) || !in_array($_POST['status'], array('0', '1'), true) || !in_array($_POST['gender'], array('Male', 'Female'), true))) {
			$error = 'Please provide valid class, salary, gender, and account status values.';
		}

		$photo = $teacher_results->photo;
		$newPhotoPath = null;
		if ($error === '' && isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
			if ($_FILES['file']['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES['file']['tmp_name'])) {
				$error = 'The teacher photo could not be uploaded. Please try again.';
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
					$error = 'Please upload a JPEG, PNG, GIF, or WebP teacher photo.';
				} else {
					$photo = $tid . '-' . bin2hex(random_bytes(8)) . '.' . $allowedImageTypes[$mimeType];
					$uploadDirectory = __DIR__ . '/../staff_images/';
					$newPhotoPath = $uploadDirectory . $photo;
					if (!move_uploaded_file($_FILES['file']['tmp_name'], $newPhotoPath)) {
						$error = 'The teacher photo could not be saved. Please try again.';
						$newPhotoPath = null;
					}
				}
			}
		}

		if ($error === '') {
			$fullname = $_POST['fullanme'];
			$email = $_POST['email'];
			$phone = $_POST['phone'];
			$gender = $_POST['gender'];
			$classid = (int) $_POST['class'];
			$dob = $_POST['dob'];
			$address = $_POST['address'];
			$employDate = $_POST['employdate'];
			$salary = (int) $_POST['salary'];
			$status = $_POST['status'];
			$discipline = $_POST['decipline'];
			$subjects = implode(',', array_values(array_unique($validSubjectIds)));
			$statement = null;
			$updateError = '';
			$updateSucceeded = false;
			try {
				$statement = $db->prepare('UPDATE `tblteacher` SET `fullname` = ?, `phone` = ?, `email` = ?, `address` = ?, `gender` = ?, `salary` = ?, `employ_date` = ?, `classid` = ?, `decipline` = ?, `subject_taken` = ?, `DOB` = ?, `status` = ?, `photo` = ? WHERE `id` = ?');
				if ($statement && $statement->bind_param('sssssisisssssi', $fullname, $phone, $email, $address, $gender, $salary, $employDate, $classid, $discipline, $subjects, $dob, $status, $photo, $tid) && $statement->execute()) {
					$updateSucceeded = true;
				} else {
					$updateError = $db->error;
				}
			} catch (mysqli_sql_exception $exception) {
				$updateError = $exception->getMessage();
			}

			if (!$updateSucceeded) {
				error_log('Unable to update teacher information: ' . $updateError);
				if ($statement) {
					$statement->close();
				}
				if ($newPhotoPath !== null && is_file($newPhotoPath)) {
					unlink($newPhotoPath);
				}
				$error = 'Unable to update teacher information. Please try again.';
			} else {
				$statement->close();
				$msg = 'Staff Info Update successfully';
				$teacher_results->fullname = $fullname;
				$teacher_results->phone = $phone;
				$teacher_results->email = $email;
				$teacher_results->address = $address;
				$teacher_results->gender = $gender;
				$teacher_results->salary = $salary;
				$teacher_results->employ_date = $employDate;
				$teacher_results->classid = $classid;
				$teacher_results->decipline = $discipline;
				$teacher_results->subject_taken = $subjects;
				$teacher_results->DOB = $dob;
				$teacher_results->status = $status;
				$teacher_results->photo = $photo;
				$teacher_SUbjecs = explode(',', $subjects);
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
        <title>Admin :: Edit Teacher Profile</title>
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
                                    <h2 class="title">Edit Teacher Profile</h2>
                                
                                </div>
                                
                                <!-- /.col-md-6 text-right -->
                            </div>
                            <!-- /.row -->
                            <div class="row breadcrumb-div">
                                <div class="col-md-6">
                                    <ul class="breadcrumb">
                                        <li><a href="dashboard.php"><i class="fa fa-home"></i> Home</a></li>
                                
                                        <li class="active">Edit Teacher Profile</li>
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
                                                    <h5>Teacher info</h5>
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
                                                <form class="" method="post" enctype="multipart/form-data">
<div class="row">
<div class="col-md-10">
<div class="form-group">
<label for="default" class="control-label">Full Name</label>

<input type="text" name="fullanme" value="<?php echo htmlentities($teacher_results->fullname);?>" class="form-control" id="fullanme" required>

</div>


<div class="row">


<div class="col-md-4">
<div class="form-group">
<label for="default" class="control-label">Staff ID.</label>

<input type="text" name="staffid" class="form-control" id="staffid" value="<?php echo htmlentities($teacher_results->username);?>" disabled required autocomplete="off">
</div>
</div>

<div class="col-md-4">

<div class="form-group">
<label for="default" class="control-label">Salary</label>
<input type="text" name="salary" class="form-control" value="<?php echo htmlentities($teacher_results->salary);?>" id="email" required>

</div></div>

<div class="col-md-4 form-group form-last">
              <label class="control-label">Account Status</label>
              <select name="status" class="form-control" id="status" required="required">
<?php  
$str=$teacher_results->status;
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


</div>

<div class="col-md-2">
					
						<div class="item dark">
						    <img src="<?php echo htmlentities(SITE_URL."staff_images/".$teacher_results->photo);?>" alt="." class="w-full" id="TeacherPhoto">
						    <div class="post-file">
							<i class="fa fa-camera fa-2x"  style="margin:7px;"></i>
							<input name="file" id="image" multiple accept="image/*" type="file" onchange="readURL(this);">
							</div>
						   
						    
					
						
						
					</div>
				</div>
</div>


<div class="row">
<div class="col-md-6">
<div class="form-group">
<label for="gender" class="control-label">Gender</label>

<select name="gender" class="form-control" id="gender" required="required">
<?php  
$gndr=$teacher_results->gender;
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

</div>
</div>

<div class="col-md-6">
<div class="form-group">
                                                    <label for="date" class="control-label">Date Of Birth</label>
                <div class='input-group date' id='datetimepicker1'>
                    <input type='text' id="date" name="dob" class="form-control" value="<?php echo htmlentities($teacher_results->DOB);?>" required class="form-control" />
                    <span class="input-group-addon">
                        <span class="glyphicon glyphicon-calendar"></span>
                    </span>
                </div>
  </div>          </div>
</div>



<div class="row">
<div class="col-md-6">

<div class="form-group">
<label for="phone" class="control-label">Phone</label>

<input type="text" name="phone" class="form-control" value="<?php echo htmlentities($teacher_results->phone);?>" id="phone" required>

</div>

</div>


<div class="col-md-6">
<div class="form-group">
<label for="default" class="control-label">Email</label>
<input type="email" name="email" class="form-control" id="email" value="<?php echo htmlentities($teacher_results->email);?>" required>
</div>

</div>

</div>

<div class="row">
<div class="col-md-6">

<div class="form-group">
<label for="default" class="control-label">Decipline</label>
<input type="text" name="decipline" class="form-control" id="decipline" value="<?php echo htmlentities($teacher_results->decipline);?>" required>

</div>

</div>

<div class="col-md-6">

<div class="form-group">
<label for="subject_taken" class="control-label">Subject(s) To Take</label>
<!--<input type="text" name="subject_taken" class="form-control" id="subject_taken" placeholder="Enter Subjects seprate with comma" required>-->

<select class="form-control select2" multiple="multiple" name="subject_to_id[]" data-placeholder="Select Subject" style="width: 100%;">
<?php 
$subject_list = $iSMartFUN->getTRows("tblsubjects");
if($subject_list)
{	
foreach($subject_list as $subject_result)
{ 
if(in_array($subject_result->id, $teacher_SUbjecs)) {
 
?>

<option value="<?php echo htmlentities($subject_result->id); ?>" selected><?php echo htmlentities($subject_result->SubjectName); ?> </option>

<?php }else{?>

<option value="<?php echo htmlentities($subject_result->id); ?>"><?php echo htmlentities($subject_result->SubjectName); ?> </option>
<?php } }}?>
                </select>

</div>
</div>

</div>

<div class="row">
<div class="col-md-6">

 <div class="form-group">
  <label for="default" class="control-label">Class</label>
 <select name="class" class="form-control" id="default" required="required">
<option value="">Select Class</option>
<?php 
$class_list = $iSMartFUN->getTRows("tblclasses");
if($class_list)
{
foreach($class_list as $result)
{ if($result->id == $teacher_results->classid){  ?>
<option value="<?php echo htmlentities($result->id); ?>" selected><?php echo htmlentities($result->ClassName); ?>&nbsp; Section-<?php echo htmlentities($result->Section); ?></option>

<?php }else{?>

<option value="<?php echo htmlentities($result->id); ?>"><?php echo htmlentities($result->ClassName); ?>&nbsp; Section-<?php echo htmlentities($result->Section); ?></option>
<?php }}} ?>
 </select>
                                                       
                                                    </div>

</div>

<div class="col-md-6">

<div class="form-group">
                                                    <label for="emplotdate" class="control-label">Date Employed</label>
                <div class='input-group date' id='datetimepicker2'>
                    <input type='text' id="emplotdate" name="employdate" class="form-control" value="<?php echo htmlentities($teacher_results->employ_date);?>" required class="form-control" />
                    <span class="input-group-addon">
                        <span class="glyphicon glyphicon-calendar"></span>
                    </span>
                </div>
            </div>
 </div>
</div>


<div class="form-group">
<label for="address" class="control-label">Address</label>

<textarea rows="5" name="address" class="form-control" required><?php echo htmlentities($teacher_results->address);?></textarea>

</div>


                                                    
                                                    <div class="form-group">
                                                        <div class="">
                                                            <button type="submit" name="submit" class="btn btn-primary">Update Now</button>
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
                    $('#TeacherPhoto')
                        .attr('src', e.target.result)
                        .width(150)
                        .height(150)
						.addClass("circular--portrait");
                };

                reader.readAsDataURL(input.files[0]);
            }
        }
</script>
        
    </body>
</html>
<?PHP }else{
echo "Teacher not found";	
}}?>
