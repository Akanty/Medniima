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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_parent'])) {
	$submitted_token = $_POST['csrf_token'] ?? '';
	$submitted_id = $_POST['delete_parent_id'] ?? '';
	$parent_id = is_string($submitted_id) ? filter_var($submitted_id, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) : false;

	if (!is_string($submitted_token) || !hash_equals($csrf_token, $submitted_token) || $parent_id === false) {
		$error = 'Unable to verify this deletion request. Refresh the page and try again.';
	} else {
		$transactionStarted = false;
		try {
			if (!$db->begin_transaction()) {
				throw new RuntimeException('Unable to start parent deletion transaction.');
			}
			$transactionStarted = true;
			$unassignStatement = $db->prepare('UPDATE `tblstudents` SET `parent_id` = 0 WHERE `parent_id` = ?');
			if (!$unassignStatement || !$unassignStatement->bind_param('i', $parent_id) || !$unassignStatement->execute()) {
				if ($unassignStatement) {
					$unassignStatement->close();
				}
				throw new RuntimeException('Unable to unassign children from parent.');
			}
			$unassignStatement->close();

			$ptaStatement = $db->prepare('DELETE FROM `tblpta_excos` WHERE `parent_id` = ?');
			if (!$ptaStatement || !$ptaStatement->bind_param('i', $parent_id) || !$ptaStatement->execute()) {
				if ($ptaStatement) {
					$ptaStatement->close();
				}
				throw new RuntimeException('Unable to remove parent PTA records.');
			}
			$ptaStatement->close();

			$parentStatement = $db->prepare('DELETE FROM `tblparent` WHERE `id` = ?');
			if (!$parentStatement || !$parentStatement->bind_param('i', $parent_id) || !$parentStatement->execute()) {
				if ($parentStatement) {
					$parentStatement->close();
				}
				throw new RuntimeException('Unable to delete the parent record.');
			}
			$parentDeleted = $parentStatement->affected_rows === 1;
			$parentStatement->close();
			if (!$parentDeleted) {
				throw new RuntimeException('The parent record was not found.');
			}
			if (!$db->commit()) {
				throw new RuntimeException('Unable to commit parent deletion.');
			}
			$transactionStarted = false;
			$msg = 'Parent deleted successfully. Their children remain in the system and are now unassigned.';
		} catch (Throwable $exception) {
			if ($transactionStarted) {
				$db->rollback();
			}
			error_log('Unable to delete parent account: ' . $exception->getMessage());
			$error = 'Unable to delete the parent record. Please try again.';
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
        <title>Admin Manage Parents</title>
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
                                    <h2 class="title">Manage Parents</h2>
                                
                                </div>
                                
                                <!-- /.col-md-6 text-right -->
                            </div>
                            <!-- /.row -->
                            <div class="row breadcrumb-div">
                                <div class="col-md-6">
                                    <ul class="breadcrumb">
            							<li><a href="dashboard.php"><i class="fa fa-home"></i> Home</a></li>
                                        <li>Parents</li>
            							<li class="active">Manage Parents</li>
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
                                                    <h5>Manage Parents</h5>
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
                                                       		 <th>Fullname</th>
                                                            <th>Parent ID</th>
                                                            <th>Phone</th>
                                                            
                                                            <th>No Of Children</th>
                                                            <th>Address</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tfoot>
                                                        <tr>
                                                          <th>#</th>
                                                            <th>Fullname</th>
                                                            <th>Parent ID</th>
                                                            <th>Phone</th>
                                                            
                                                            <th>No Of Children</th>
                                                            <th>Address</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </tfoot>
                                                    <tbody>
<?php 
$tblparent_condition['order_by'] = 'date DESC';
$parent_list = $iSMartFUN->getTRows("tblparent",$tblparent_condition);



$cnt=1;
if($parent_list)
{
foreach($parent_list as $result)
{ 
$sql1 ="SELECT StudentId from tblstudents where parent_id='$result->id' ";
$query1 = $db ->query($sql1);
$results1=$query1->fetch_object();
$totalstudents=$query1->num_rows;

  ?>
<tr>
 <td><?php echo htmlentities($cnt);?></td>
                                                            
                                                           
                                                            <td><?php echo htmlentities($result->title." ".$result->fullname);?></td>
                                                            <td><?php echo htmlentities($result->username);?></td>
                                                            <td><?php echo htmlentities($result->phone);?></td>
                                                            <td><?php echo htmlentities($totalstudents);?></td>
                                                            <td><?php echo htmlentities($result->address);?></td>
                                                            
<td>
<a href="edit-parent.php?pid=<?php echo htmlentities($result->id);?>"><i class="fa fa-edit" title="Edit Record"></i> </a> &nbsp;&nbsp;&nbsp;&nbsp;
<form method="post" style="display:inline" onsubmit="return confirm('Delete this parent account? Their children will remain, but will no longer be assigned to this parent.');">
    <input type="hidden" name="csrf_token" value="<?php echo htmlentities($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="delete_parent_id" value="<?php echo (int) $result->id; ?>">
    <button type="submit" name="delete_parent" value="1" class="btn btn-danger btn-xs" aria-label="Delete parent">Delete</button>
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

