<?php
	require_once __DIR__ . '/core/legacy_action_guard.php';
	require_once __DIR__ . '/conn.php';
	if(isset($_POST['newtelegram'])){
		$newtelegram = trim((string)$_POST['newtelegram']);
		$valid = strlen($newtelegram) <= 255 && filter_var($newtelegram, FILTER_VALIDATE_URL) && strtolower((string)parse_url($newtelegram, PHP_URL_SCHEME)) === 'https';
		$stmt = $valid ? $conn->prepare('INSERT INTO telegramme(value,status) VALUES (?,0)') : null;
		if($stmt){$stmt->bind_param('s',$newtelegram);$chk=$stmt->execute();$stmt->close();}else{$chk=false;}
		echo $chk ? '<script>alert("Telegram link added");</script>' : '<script>alert("Enter a valid HTTPS Telegram link");</script>';
	}
	if(isset($_POST['telegramid'])){
		$value = trim((string)$_POST['telegramid']);
		try{
			$conn->begin_transaction();
			$stmt=$conn->prepare('SELECT id FROM telegramme WHERE value=? LIMIT 1 FOR UPDATE');$stmt->bind_param('s',$value);$stmt->execute();$stmt->bind_result($selectedId);$found=$stmt->fetch();$stmt->close();
			if(!$found)throw new RuntimeException('Telegram link was not found.');
			$conn->query('UPDATE telegramme SET status=0');
			$stmt=$conn->prepare('UPDATE telegramme SET status=1 WHERE id=?');$id=(int)$selectedId;$stmt->bind_param('i',$id);$stmt->execute();$stmt->close();$conn->commit();
		}catch(Throwable $error){try{$conn->rollback();}catch(Throwable $ignored){}error_log('[addtelegram] '.$error->getMessage());}
	}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Dashboard</title>
  <link rel="stylesheet" href="vendors/mdi/css/materialdesignicons.min.css">
  <link rel="stylesheet" href="vendors/feather/feather.css">
  <link rel="stylesheet" href="vendors/base/vendor.bundle.base.css">
  <link rel="stylesheet" href="vendors/flag-icon-css/css/flag-icon.min.css"/>
  <link rel="stylesheet" href="vendors/font-awesome/css/font-awesome.min.css">
  <link rel="stylesheet" href="vendors/jquery-bar-rating/fontawesome-stars-o.css">
  <link rel="stylesheet" href="vendors/jquery-bar-rating/fontawesome-stars.css">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="assets/pro-admin.css">
  <link rel="stylesheet" href="assets/pro-legacy.css">
  <link rel="stylesheet" href="plugins/datatables/dataTables.bootstrap.css">
  <link rel="stylesheet" href="vendors/datatables/jquery.dataTables.min.css">
  <link rel="stylesheet" href="vendors/datatables/fixedHeader.dataTables.min.css">
  <link rel="shortcut icon" href="images/favicon.png" />
  <style>
	.cool-input {
        border: 2px solid #007bff;
        border-radius: 0.25rem;
        padding: 0.5rem 1rem;
        font-size: 1rem;
        transition: all 0.3s ease;
    }
    .cool-input:focus {
        border-color: #0056b3;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }
    .cool-input::placeholder {
        color: #6c757d;
        opacity: 1;
    }
	.cool-button {
        padding: 0.5rem 1rem;
        font-size: 1rem;
        border-radius: 0.25rem;
        transition: all 0.3s ease;
    }
    .cool-button:hover {
        background-color: #0056b3;
        color: #fff;
    }
    .cool-button.btn-secondary:hover {
        background-color: #343a40;
        color: #fff;
    }
	#copied{
		visibility: hidden;
		z-index: 1;
		position: fixed;
		bottom: 50%;
		background-color: #333;
		color: #fff;
		border-radius: 6px;
		padding: 16px;
		max-width: 250px;
		font-size: 17px;
	}	   
	#copied.show {
		visibility: visible;
		-webkit-animation: fadein 0.5s, fadeout 0.5s 2.5s;
		animation: fadein 0.5s, fadeout 0.5s 2.5s;
	}
  </style>
  <link rel="stylesheet" href="assets/admin-unified.css?v=20260720-8">
</head>
<body>
  <div class="container-scroller">
    <nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
      <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-center">
        <a class="navbar-brand brand-logo" href="dashboard.php"><img src="images/logo.png" alt="logo"/></a>
        <a class="navbar-brand brand-logo-mini" href="dashboard.php"><img src="images/logo-mini.png" alt="logo"/></a>
      </div>
      <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end">
        <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
          <span class="icon-menu"></span>
        </button>       
        <ul class="navbar-nav navbar-nav-right">           
          <li class="nav-item dropdown d-flex mr-4 ">
            <a class="nav-link count-indicator dropdown-toggle d-flex align-items-center justify-content-center" id="notificationDropdown" href="#" data-toggle="dropdown">
              <i class="icon-cog"></i>
            </a>
            <div class="dropdown-menu dropdown-menu-right navbar-dropdown preview-list" aria-labelledby="notificationDropdown">
              <p class="mb-0 font-weight-normal float-left dropdown-header">Settings</p>              
              <a class="dropdown-item preview-item" href="logout.php">
                  <i class="icon-inbox"></i> Logout
              </a>
            </div>
          </li>
        </ul>
        <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
          <span class="icon-menu"></span>
        </button>
      </div>
    </nav>
    <div class="container-fluid page-body-wrapper">
      <nav class="sidebar sidebar-offcanvas" id="sidebar">
        <div class="user-profile">
          <div class="user-image">
            <img src="images/faces/face28.png">
          </div>
          <div class="user-name">
              BDG Control
          </div>
          <div class="user-designation">
              Admin
          </div>
        </div>
        <?php include 'compass.php';?>
      </nav>
      <div class="main-panel">
        <div class="content-wrapper">
          <div class="row">
            <div class="col-sm-12 mb-4 mb-xl-0">
              <h4 class="font-weight-bold text-dark">Add Telegram</h4>
            </div>
          </div> 
		  <div class="row">
			<form action="#" id="telegramform" method="post" autocomplete="off">
				<input name="newtelegram" type="text" placeholder="Add new telegram" class="flex-grow-1 cool-input" style="height: 40px;" />
				<br>
				<br>
				<button type="submit" class="btn btn-primary cool-button mr-2">Add</button>
			</form>
          </div>
		  <div class="row">
            <?php
				$sel_upi = "SELECT * FROM telegramme WHERE status='0' OR status='1'";
				$upi_r = mysqli_query($conn, $sel_upi);
			?>
				<form action="#" id="telgramsave" method="post" autocomplete="off">
			<?php	while ($row = mysqli_fetch_array($upi_r)) {
			?>
				<input name="telegramid" type="radio" value="<?php echo $row['value']; ?>" <?php if($row['status']==1){echo "checked";} ?> style="margin-top: 10px; margin-left:12px;" />
				<label for="<?php echo $row['value']; ?>"><?php echo $row['value']; ?></label>
				</br>
			<?php	}
			?>
				<button type="submit" class="btn btn-primary cool-button mr-2">Save</button>
				</form>
          </div>		  					  		  		  
        </div>
        <footer class="footer">
          <div class="d-sm-flex justify-content-center justify-content-sm-between">
            <span class="text-muted d-block text-center text-sm-left d-sm-inline-block">Copyright © BDG Control 2025</span>
          </div>
        </footer>
      </div>
    </div>
  </div>
  <script src="vendors/base/vendor.bundle.base.js"></script>
  <script src="js/off-canvas.js"></script>
  <script src="js/hoverable-collapse.js"></script>
  <script src="js/template.js"></script>
  <script src="vendors/chart.js/Chart.min.js"></script>
  <script src="vendors/jquery-bar-rating/jquery.barrating.min.js"></script>
  <script src="js/dashboard.js"></script>
  <script src="vendors/datatables/jquery.dataTables.min.js"></script>
  <script>	
	if ( window.history.replaceState ) {
        window.history.replaceState( null, null, window.location.href );
    }
  </script>
  <script src="assets/admin-unified.js?v=20260720-8"></script>
</body>

</html>
