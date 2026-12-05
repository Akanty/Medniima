<?php
$msg = '';
$error = '';

session_start();
error_reporting(0);
include('../controller/header.php');
if (empty($_SESSION['alogin'])) {
	header('Location: ' . SITE_URL . 'login');
	exit();
}

if (empty($_SESSION['admin_account_delete_token'])) {
	$_SESSION['admin_account_delete_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['admin_account_delete_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_teacher'])) {
	$submitted_token = $_POST['csrf_token'] ?? '';
	$submitted_id = $_POST['delete_teacher_id'] ?? '';
	$teacher_id = is_string($submitted_id) ? filter_var($submitted_id, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) : false;

	if (!is_string($submitted_token) || !hash_equals($csrf_token, $submitted_token) || $teacher_id === false) {
		$error = 'Unable to verify this deletion request. Refresh the page and try again.';
	} else {
		$photo = '';
		$submissionFiles = array();
		$transactionStarted = false;
		try {
			$teacherStatement = $db->prepare('SELECT `photo` FROM `tblteacher` WHERE `id` = ?');
			if (!$teacherStatement || !$teacherStatement->bind_param('i', $teacher_id) || !$teacherStatement->execute()) {
				if ($teacherStatement) {
					$teacherStatement->close();
				}
				throw new RuntimeException('Unable to load the teacher record.');
			}
			$teacherStatement->bind_result($photo);
			$teacherFound = $teacherStatement->fetch();
			$teacherStatement->close();
			if (!$teacherFound) {
				throw new RuntimeException('The teacher record was not found.');
			}

			$submissionStatement = $db->prepare('SELECT `file` FROM `tblsubmited_assignment` WHERE `assignment_id` IN (SELECT `id` FROM `tblassignment` WHERE `teacher_id` = ?)');
			if (!$submissionStatement || !$submissionStatement->bind_param('i', $teacher_id) || !$submissionStatement->execute()) {
				if ($submissionStatement) {
					$submissionStatement->close();
				}
				throw new RuntimeException('Unable to load teacher assignment submissions.');
			}
			$submissionStatement->bind_result($submissionFile);
			while ($submissionStatement->fetch()) {
				$submissionFiles[] = $submissionFile;
			}
			$submissionStatement->close();

			if (!$db->begin_transaction()) {
				throw new RuntimeException('Unable to start teacher deletion transaction.');
			}
			$transactionStarted = true;
			$submissionStatement = $db->prepare('DELETE FROM `tblsubmited_assignment` WHERE `assignment_id` IN (SELECT `id` FROM `tblassignment` WHERE `teacher_id` = ?)');
			if (!$submissionStatement || !$submissionStatement->bind_param('i', $teacher_id) || !$submissionStatement->execute()) {
				if ($submissionStatement) {
					$submissionStatement->close();
				}
				throw new RuntimeException('Unable to remove the teacher assignment submissions.');
			}
			$submissionStatement->close();

			$assignmentStatement = $db->prepare('DELETE FROM `tblassignment` WHERE `teacher_id` = ?');
			if (!$assignmentStatement || !$assignmentStatement->bind_param('i', $teacher_id) || !$assignmentStatement->execute()) {
				if ($assignmentStatement) {
					$assignmentStatement->close();
				}
				throw new RuntimeException('Unable to remove the teacher assignments.');
			}
			$assignmentStatement->close();

			$deleteStatement = $db->prepare('DELETE FROM `tblteacher` WHERE `id` = ?');
			if (!$deleteStatement || !$deleteStatement->bind_param('i', $teacher_id) || !$deleteStatement->execute()) {
				if ($deleteStatement) {
					$deleteStatement->close();
				}
				throw new RuntimeException('Unable to delete the teacher record.');
			}
			$teacherDeleted = $deleteStatement->affected_rows === 1;
			$deleteStatement->close();
			if (!$teacherDeleted) {
				throw new RuntimeException('The teacher record was not found.');
			}
			if (!$db->commit()) {
				throw new RuntimeException('Unable to commit teacher deletion.');
			}
			$transactionStarted = false;
			$msg = 'Teacher and their assignments and submissions deleted successfully.';
			$photoPath = __DIR__ . '/../staff_images/' . basename((string) $photo);
			if ($photo !== '' && is_file($photoPath) && !unlink($photoPath)) {
				error_log('Unable to remove deleted teacher profile photo.');
			}
			$submissionCheck = $db->prepare('SELECT 1 FROM `tblsubmited_assignment` WHERE `file` = ? LIMIT 1');
			if ($submissionCheck) {
				foreach (array_unique($submissionFiles) as $submissionFile) {
					$fileName = basename((string) $submissionFile);
					if ($fileName === '' || !$submissionCheck->bind_param('s', $fileName) || !$submissionCheck->execute() || !$submissionCheck->store_result()) {
						continue;
					}
					$fileStillUsed = $submissionCheck->num_rows > 0;
					$submissionCheck->free_result();
					$filePath = __DIR__ . '/../doc/' . $fileName;
					if (!$fileStillUsed && is_file($filePath) && !unlink($filePath)) {
						error_log('Unable to remove deleted teacher assignment file.');
					}
				}
				$submissionCheck->close();
			} else {
				error_log('Unable to check whether deleted teacher assignment files are still in use.');
			}
		} catch (Throwable $exception) {
			if ($transactionStarted) {
				$db->rollback();
			}
			error_log('Unable to delete teacher account: ' . $exception->getMessage());
			$error = 'Unable to delete the teacher record. Please try again.';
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
        <title>Admin Manage Teachers</title>
        <?php include('includes/css.html');?>
          <style>
        .errorWrap {
    padding: 10px;
    margin: 0 0 20px 0;
    background: #fff;
    border-left: 4px solid #dd3d36;
    -webkit-box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
    box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
}
.succWrap{
    padding: 10px;
    margin: 0 0 20px 0;
    background: #fff;
    border-left: 4px solid #5cb85c;
    -webkit-box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
    box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
}
        </style>
    </head>
    <body class="top-navbar-fixed">
        <div class="main-wrapper">

            <!-- ========== TOP NAVBAR ========== -->
   <?php include('includes/topbar.php');?> 
            <!-- ========== WRAPPER FOR BOTH SIDEBARS & MAIN CONTENT ========== -->
            <div class="content-wrapper">
                <div class="content-container">
<?php include('includes/leftbar.php');?>  

                    <div class="main-page">
                        <div class="container-fluid">
                            <div class="row page-title-div">
                                <div class="col-md-6">
                                    <h2 class="title">Manage Teachers</h2>
                                
                                </div>
                                
                                <!-- /.col-md-6 text-right -->
                            </div>
                            <!-- /.row -->
                            <div class="row breadcrumb-div">
                                <div class="col-md-6">
                                    <ul class="breadcrumb">
            							<li><a href="index.php"><i class="fa fa-home"></i> Home</a></li>
                                        <li> Teacher</li>
            							<li class="active">Manage Teachers</li>
            						</ul>
                                </div>
                             
                            </div>
                            <!-- /.row -->
                        </div>
                        <!-- /.container-fluid -->

                        <section class="section">
                            <div class="container-fluid">

                             
<div id="divToPrint">
                                <div class="row">
                                    <div class="col-md-12">

                                        <div class="panel">
                                            <div class="panel-heading">
                                                <div class="panel-title">
                                                    <h5>Manage Teachers</h5>
                                                </div>
                                            </div>
<?php if($msg){?>
<div class="alert alert-success left-icon-alert" role="alert">
 <strong>Well done!</strong><?php echo htmlentities($msg); ?>
 </div><?php } 
else if($error){?>
    <div class="alert alert-danger left-icon-alert" role="alert">
                                            <strong>Oh snap!</strong> <?php echo htmlentities($error); ?>
                                        </div>
                                        <?php } ?>
                                             
                                            <div class="panel-body p-20">

                                                <table id="example" class="display table table-striped table-bordered" cellspacing="0" width="100%">
                                                    <thead>
                                                        <tr>
                                                            <th>#</th>
                                                            <th>Photo</th>
                                                            <th>Fullname</th>
                                                            <th>Staff ID</th>
                                                            <th>Class</th>
                                                            <th>Employed Date</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tfoot>
                                                        <tr>
                                                          <th>#</th>
                                                            <th>Photo</th>
                                                            <th>Fullname</th>
                                                            <th>Staff ID</th>
                                                            <th>Class</th>
                                                            <th>Employed Date</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </tfoot>
                                                    <tbody>
<?php 
$tblteacher_condition['order_by'] = 'date DESC';
$teacher_list = $iSMartFUN->getTRows("tblteacher",$tblteacher_condition);



$cnt=1;
if($teacher_list)
{
foreach($teacher_list as $result)
{ 

$get_class_condition['where'] = array('id' =>$result->classid);
$get_class_condition['return_type'] = 'single'; 
$Class_details = $iSMartFUN->getTRows("tblclasses",$get_class_condition);

  ?>
<tr>
 <td><?php echo htmlentities($cnt);?></td>
                                                            
                                                            <td><img src="<?php echo htmlentities("../staff_images/".$result->photo);?>" width="100px" height="100px"/></td>
                                                            <td><?php echo htmlentities($result->fullname);?></td>
                                                            <td><?php echo htmlentities($result->username);?></td>
                                                            <td><?php echo htmlentities($Class_details->ClassName);?></td>
                                                            <td><?php echo htmlentities($result->employ_date);?></td>
                                                            
<td>
<a href="edit-teacher.php?tid=<?php echo htmlentities($result->id);?>"><i class="fa fa-edit" title="Edit Record"></i> </a> &nbsp;&nbsp;&nbsp;&nbsp;
<form method="post" style="display:inline" onsubmit="return confirm('Permanently delete this teacher, all of their assignments, and all student submissions for those assignments?');">
    <input type="hidden" name="csrf_token" value="<?php echo htmlentities($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="delete_teacher_id" value="<?php echo (int) $result->id; ?>">
    <button type="submit" name="delete_teacher" value="1" class="btn btn-danger btn-xs" aria-label="Delete teacher">Delete</button>
</form>

</td>
</tr>
<?php $cnt=$cnt+1;}} ?>
                                                       
                                                    
                                                    </tbody>
                                                </table>
</div>
                                         
                                                <!-- /.col-md-12 -->
                                            </div>
                                        </div>
                                    </div>
                                    <!-- /.col-md-6 -->

                                                               
                                                </div>
                                                <!-- /.col-md-12 -->
                                            </div>
                                        </div>
                                        <!-- /.panel -->
                                    </div>
                                    <!-- /.col-md-6 -->

                                </div>
                                <!-- /.row -->

                            </div>
                            <!-- /.container-fluid -->
                        </section>
                        <!-- /.section -->

                    </div>
                    <!-- /.main-page -->

                    

                </div>
                <!-- /.content-container -->
            </div>
            <!-- /.content-wrapper -->

        </div>
        <!-- /.main-wrapper -->

        <!-- ========== COMMON JS FILES ========== -->
        <script src="<?php echo SITE_URL;?>admin/js/jquery/jquery-2.2.4.min.js"></script>
        <script src="<?php echo SITE_URL;?>admin/js/bootstrap/bootstrap.min.js"></script>
        <script src="<?php echo SITE_URL;?>admin/js/pace/pace.min.js"></script>
        <script src="<?php echo SITE_URL;?>admin/js/lobipanel/lobipanel.min.js"></script>
        <script src="<?php echo SITE_URL;?>admin/js/iscroll/iscroll.js"></script>

        <!-- ========== PAGE JS FILES ========== -->
        <script src="<?php echo SITE_URL;?>admin/js/prism/prism.js"></script>
        <script src="<?php echo SITE_URL;?>admin/js/DataTables/datatables.min.js"></script>

        <!-- ========== THEME JS ========== -->
        <script src="<?php echo SITE_URL;?>admin/js/main.js"></script>
        <script>
            $(function($) {
                $('#example').DataTable();

                $('#example2').DataTable( {
                    "scrollY":        "300px",
                    "scrollCollapse": true,
                    "paging":         false
                } );

                $('#example3').DataTable();
            });
        </script>
        
        
         <script type="text/javascript">     
    function PrintDiv() {    
       var divToPrint = document.getElementById('divToPrint');
       var popupWin = window.open('', '_blank', 'width=300,height=300');
       popupWin.document.open();
       popupWin.document.write('<html><link rel="stylesheet" href="css/bootstrap.min.css" media="screen" ><link rel="stylesheet" href="css/font-awesome.min.css" media="screen" ><link rel="stylesheet" href="css/animate-css/animate.min.css" media="screen" ><link rel="stylesheet" href="css/lobipanel/lobipanel.min.css" media="screen" ><link rel="stylesheet" href="css/prism/prism.css" media="screen" ><link rel="stylesheet" href="css/main.css" media="screen" ><body onload="window.print()">' + divToPrint.innerHTML + '</html>');
        popupWin.document.close();
            }
 </script>
        
        
    </body>
</html>

