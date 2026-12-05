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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student'])) {
	$submitted_token = $_POST['csrf_token'] ?? '';
	$submitted_id = $_POST['delete_student_id'] ?? '';
	$student_id = is_string($submitted_id) ? filter_var($submitted_id, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) : false;

	if (!is_string($submitted_token) || !hash_equals($csrf_token, $submitted_token) || $student_id === false) {
		$error = 'Unable to verify this deletion request. Refresh the page and try again.';
	} else {
		$photo = '';
		$submissionFiles = array();
		$transactionStarted = false;
		try {
			$studentStatement = $db->prepare('SELECT `photo` FROM `tblstudents` WHERE `StudentId` = ?');
			if (!$studentStatement || !$studentStatement->bind_param('i', $student_id) || !$studentStatement->execute()) {
				if ($studentStatement) {
					$studentStatement->close();
				}
				throw new RuntimeException('Unable to load the student record.');
			}
			$studentStatement->bind_result($photo);
			$studentFound = $studentStatement->fetch();
			$studentStatement->close();
			if (!$studentFound) {
				throw new RuntimeException('The student record was not found.');
			}

			$submissionStatement = $db->prepare('SELECT `file` FROM `tblsubmited_assignment` WHERE `student_id` = ?');
			if (!$submissionStatement || !$submissionStatement->bind_param('i', $student_id) || !$submissionStatement->execute()) {
				if ($submissionStatement) {
					$submissionStatement->close();
				}
				throw new RuntimeException('Unable to load student assignment submissions.');
			}
			$submissionStatement->bind_result($submissionFile);
			while ($submissionStatement->fetch()) {
				$submissionFiles[] = $submissionFile;
			}
			$submissionStatement->close();

			if (!$db->begin_transaction()) {
				throw new RuntimeException('Unable to start student deletion transaction.');
			}
			$transactionStarted = true;
			foreach (array(
				'DELETE FROM `quiz_result` WHERE `student_id` = ?',
				'DELETE FROM `tblresult` WHERE `StudentId` = ?',
				'DELETE FROM `tblsubmited_assignment` WHERE `student_id` = ?',
				'DELETE FROM `tblscracth_card_use` WHERE `student_id` = ?',
				'DELETE FROM `tblstudents` WHERE `StudentId` = ?'
			) as $deleteSql) {
				$deleteStatement = $db->prepare($deleteSql);
				if (!$deleteStatement || !$deleteStatement->bind_param('i', $student_id) || !$deleteStatement->execute()) {
					if ($deleteStatement) {
						$deleteStatement->close();
					}
					throw new RuntimeException('Unable to delete the student record and related data.');
				}
				if (strpos($deleteSql, 'DELETE FROM `tblstudents`') !== false && $deleteStatement->affected_rows !== 1) {
					$deleteStatement->close();
					throw new RuntimeException('The student record was not deleted.');
				}
				$deleteStatement->close();
			}
			if (!$iSMartFUN->syncParentChildren()) {
				throw new RuntimeException('Unable to synchronize parent-child assignments.');
			}
			if (!$db->commit()) {
				throw new RuntimeException('Unable to commit student deletion.');
			}
			$transactionStarted = false;
			$msg = 'Student and related result, quiz, submission, and scratch-card usage records deleted successfully.';
			$photoPath = __DIR__ . '/../student_passport/' . basename((string) $photo);
			if ($photo !== '' && is_file($photoPath) && !unlink($photoPath)) {
				error_log('Unable to remove deleted student profile photo.');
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
						error_log('Unable to remove deleted student assignment file.');
					}
				}
				$submissionCheck->close();
			} else {
				error_log('Unable to check whether deleted student assignment files are still in use.');
			}
		} catch (Throwable $exception) {
			if ($transactionStarted) {
				$db->rollback();
			}
			error_log('Unable to delete student account: ' . $exception->getMessage());
			$error = 'Unable to delete the student record. Please try again.';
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
        <title>Admin Manage Students</title>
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
                                    <h2 class="title">Manage Students</h2>
                                
                                </div>
                                
                                <!-- /.col-md-6 text-right -->
                            </div>
                            <!-- /.row -->
                            <div class="row breadcrumb-div">
                                <div class="col-md-6">
                                    <ul class="breadcrumb">
            							<li><a href="dashboard.php"><i class="fa fa-home"></i> Home</a></li>
                                        <li> Students</li>
            							<li class="active">Manage Students</li>
            						</ul>
                                </div>
                             
                            </div>
                            <!-- /.row -->
                        </div>
                        <!-- /.container-fluid -->

                        <section class="section">
                            <div class="container-fluid">

                             

                                <div class="row">
                                    <div class="col-md-12">

                                        <div class="panel">
                                            <div class="panel-heading">
                                                <div class="panel-title">
                                                    <h5>View Students Info</h5>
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
                                                            <th>Student Name</th>
                                                            <th>Roll Id</th>
                                                            <th>Class</th>
                                                            <th>Reg Date</th>
                                                            <th>Status</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tfoot>
                                                        <tr>
                                                          <th>#</th>
                                                            <th>Student Name</th>
                                                            <th>Roll Id</th>
                                                            <th>Class</th>
                                                            <th>Reg Date</th>
                                                            <th>Status</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </tfoot>
                                                    <tbody>
<?php $query = $db->query("SELECT tblstudents.StudentName,tblstudents.RollId,tblstudents.RegDate,tblstudents.StudentId,tblstudents.Status,tblclasses.ClassName,tblclasses.Section from tblstudents left join tblclasses on tblclasses.id=tblstudents.ClassId");

$cnt=1;
if($query->num_rows > 0)
{
while($result = $query->fetch_object())
{   ?>
<tr>
 <td><?php echo htmlentities($cnt);?></td>
                                                            <td><?php echo htmlentities($result->StudentName);?></td>
                                                            <td><?php echo htmlentities($result->RollId);?></td>
                                                            <td><?php echo htmlentities($result->ClassName ?? 'Unassigned');?><?php if (!empty($result->Section)) { ?>(<?php echo htmlentities($result->Section);?>)<?php } ?></td>
                                                            <td><?php echo htmlentities($result->RegDate);?></td>
                                                             <td><?php if($result->Status==1){
echo htmlentities('Active');
}
else{
   echo htmlentities('Blocked'); 
}
                                                                ?></td>
<td>
<a href="edit-student.php?stid=<?php echo htmlentities($result->StudentId);?>"><i class="fa fa-edit" title="Edit Record"></i> </a> 
<form method="post" style="display:inline" onsubmit="return confirm('Permanently delete this student, including results, quiz attempts, assignment submissions, and scratch-card usage?');">
    <input type="hidden" name="csrf_token" value="<?php echo htmlentities($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="delete_student_id" value="<?php echo (int) $result->StudentId; ?>">
    <button type="submit" name="delete_student" value="1" class="btn btn-danger btn-xs" aria-label="Delete student">Delete</button>
</form>
</td>
</tr>
<?php $cnt=$cnt+1;}} ?>
                                                       
                                                    
                                                    </tbody>
                                                </table>

                                         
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
        <script src="js/jquery/jquery-2.2.4.min.js"></script>
        <script src="js/bootstrap/bootstrap.min.js"></script>
        <script src="js/pace/pace.min.js"></script>
        <script src="js/lobipanel/lobipanel.min.js"></script>
        <script src="js/iscroll/iscroll.js"></script>

        <!-- ========== PAGE JS FILES ========== -->
        <script src="js/prism/prism.js"></script>
        <script src="js/DataTables/datatables.min.js"></script>

        <!-- ========== THEME JS ========== -->
        <script src="js/main.js"></script>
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
    </body>
</html>

