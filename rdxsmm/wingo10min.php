<?php
	session_start();
	if($_SESSION['unohs'] == null){
		header("location:index.php?msg=unauthorized");
	}
?>
<?php
		include ("conn.php");
		require_once dirname(__DIR__) . '/saas_lottery/admin_override.php';

		$_periodId = sl_admin_override_period_id('WinGo_30S');
		$samasyephalitansa_dhadi = ['atadaaidi' => $_periodId];
		$_pendingOverride = sl_admin_override_get_pending($conn, 'WinGo_30S');
		$uhisisankhye = $_pendingOverride ? (string)$_pendingOverride['premium'] : 'NOT SET';
		$uhisiperiod = $_pendingOverride ? (string)$_pendingOverride['issue_number'] : '';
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
              <h4 class="font-weight-bold text-dark">WinGo 30Sec</h4>
            </div>
          </div> 
		  <div class="row">
			<div class="col-sm-6 text-left">
              <h5>Count Down : <span id="demo"></span></h5>
			</div>
			<div class="col-sm-6 text-right">
			  <h5>Period Id : <span id="activeperiodid"><?php echo $samasyephalitansa_dhadi['atadaaidi'];?></span></h5>
			  <input type="hidden" name="periodid" id="periodid" value="<?php echo $samasyephalitansa_dhadi['atadaaidi'];?>">	
			</div>
          </div>
		  <div class="row">
            <div class="col-sm-12">
			  <!-- Override Status Banner -->
			  <?php if($uhisisankhye !== 'NOT SET'): ?>
			  <div id="override-banner" style="background:linear-gradient(135deg,#ff416c,#ff4b2b);color:#fff;border-radius:10px;padding:14px 20px;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;box-shadow:0 4px 15px rgba(255,65,108,0.35)">
			    <div>
			      <span style="font-size:20px;margin-right:8px">🎯</span>
			      <strong style="font-size:16px">OVERRIDE ACTIVE</strong>
			      <span style="margin-left:10px;background:rgba(255,255,255,0.25);padding:4px 12px;border-radius:20px;font-size:18px;font-weight:bold"><?php echo $uhisisankhye; ?></span>
			    </div>
				    <div style="font-size:12px;opacity:0.9;text-align:right">Target period: <strong><?php echo htmlspecialchars($uhisiperiod, ENT_QUOTES, 'UTF-8'); ?></strong><br>After that: <strong>AUTO TREND resumes</strong></div>
			  </div>
			  <?php else: ?>
			  <div style="background:linear-gradient(135deg,#11998e,#38ef7d);color:#fff;border-radius:10px;padding:14px 20px;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;box-shadow:0 4px 15px rgba(17,153,142,0.3)">
			    <div>
			      <span style="font-size:20px;margin-right:8px">✅</span>
			      <strong style="font-size:16px">AUTO MODE</strong>
			      <span style="margin-left:10px;opacity:0.85;font-size:13px">Running on SaaS real feed trend</span>
			    </div>
			    <div style="font-size:12px;opacity:0.9">Set a number below to<br>override NEXT period only</div>
			  </div>
			  <?php endif; ?>

				  <form action="itticina_geluvu_zehn.php" id="pre" method="POST">
					<input type="hidden" name="periodid" id="overrideperiodid" value="<?php echo htmlspecialchars($samasyephalitansa_dhadi['atadaaidi'], ENT_QUOTES, 'UTF-8'); ?>">
				<h6 style="text-align:center;font-weight:bold;margin-bottom:12px">Set Override Number (0-9) — Applies to NEXT period only</h6>
				<!-- Quick number grid -->
				<div style="display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin-bottom:14px">
				  <?php for($n=0;$n<=9;$n++): ?>
				  <button type="button" onclick="quickSet(<?php echo $n; ?>)" class="btn <?php echo ($uhisisankhye==$n)?'btn-danger':'btn-outline-secondary'; ?>" style="font-size:22px;font-weight:bold;padding:12px 0;border-radius:8px;border-width:2px"><?php echo $n; ?></button>
				  <?php endfor; ?>
				</div>
				<div class="d-flex align-items-center">				
					<input type="text" name="username" id="next" placeholder="Or type 0-9 manually" class="flex-grow-1 cool-input" style="height:40px">					
				</div>
				<div class="d-flex align-items-center mt-3">
					<button type="button" onclick="sub()" class="btn btn-primary cool-button mr-2">🎯 Confirm Override</button>
					<button type="button" onclick="unsetman()" class="btn btn-secondary cool-button">✖ Clear Override (Auto mode)</button>
				</div>
			  </form>
            </div>
          </div>
		  			
		  <div class="row">
            <div class="col-sm-12"> 
			  <div class="d-flex align-items-center mt-3">	
				<p>
					<span style="color:#333">TOTAL BET AMOUNT : </span><span id = "tobet" style="color:#333">0  </span>
				</p>
			  </div>
			  <table id="example1" class="table table-bordered table-striped">
				<thead>
					<tr>
						<th>Result</th>
						<th>Number</th>
						<th>Bet</th>
						<th>No. of User</th>
						<th>Amount to Pay</th>
					</tr>
				</thead>
				<tbody id="betdetail">
					<?php 
						$samasye = mysqli_query($conn,"select * from `hastacalita_phalitansa_zehn`");
						$i=0;
						while($dhadi = mysqli_fetch_array($samasye)){
							$i++;
					?>
							<tr>
								<td><?php echo $dhadi["banna"]; ?></td>
								<td><?php echo $dhadi["sankhye"]; ?></td>
								<td class="text-orange">wait..</td>
								<td class="text-orange">wait..</td>
								<td class="text-orange">wait..</td>
							</tr>
					<?php
						}
					?>
				</tbody>
			  </table>
            </div>			
          </div>
		  <div class="row">
            <div class="col-sm-12">
				<div class="d-flex align-items-center mt-3">
					<h5>Live Bets</h5>
				</div>
				<table id="example2" class="table table-bordered table-striped">
					<thead>
						<tr>
							<th>User ID</th>
							<th>Value</th>
							<th>Amount</th>
							<th>Mobile</th>
							<th>Balance</th>
						</tr>
					</thead>
					<tbody>
		 
					</tbody>
				</table>
			</div>
		  </div>
		  <div class="row">
			<div class="col-sm-12 offset-sm-4 mt-3">
				<h5 id="copied" style="text-align:center; font-weight:bold">Enter a number from 0-9</h5>
			</div>
		  </div>
        </div>
        <footer class="footer">
          <div class="d-sm-flex justify-content-center justify-content-sm-between">
            <span class="text-muted d-block text-center text-sm-left d-sm-inline-block">Copyright © battery247.in 2024</span>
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
	$(function () {
		$('#example1').DataTable({
		  "paging": false,
		  "lengthChange": false,
		  "searching": false,
		  "ordering": false,
		  "info": false,
		  "autoWidth": true,
		  "pageLength": 15
		});
	});
	$(document).ready(function () {
		var xyz = setInterval(function() { 
		wingoonetotal();
		getbettingdata('getdata');
		}, 2000);
	});
	function wingoonetotal()
	{
		$.ajax({
		type: "Post",
		url: "ottu_gellaluhogiondu_zehn.php",
		success: function (html) {
		 document.getElementById("tobet").innerHTML = html;		 
		  return false;
		  },
		  error: function (e) {}
		  });
	}
	function getbettingdata(actiontype)
	{
		var periodid=$("#periodid").val();
			$.ajax({
			type: "Post",
			data:"periodid=" + periodid + "& actiontype=" + actiontype ,
			url: "mottavannupadeyiri_zehn.php",
			success: function (html) {
			 document.getElementById("betdetail").innerHTML = html;
			  return false;
			  },
			  error: function (e) {}
			  });
	}
	function fetchServerTime() {
		return fetch('servertime')
			.then(response => {
				if (!response.ok) {
					throw new Error(`Failed to fetch server time. Status: ${response.status}`);
				}
				return response.json().then(data => data.serverTime);
			});
	}
	function sub(){
		var p=document.getElementById("next").value;
		if(p==''){			 
		   var x = document.getElementById("copied");
			x.className = "show";
			setTimeout(function () { x.className = x.className.replace("show", ""); }, 3000); 
		}else if(-1<p && p<10){
			console.log(p);
		 document.getElementById("pre").submit();  
		}else{
			 console.log("3");
			var x = document.getElementById("copied");
			x.className = "show";
			setTimeout(function () { x.className = x.className.replace("show", ""); }, 3000); 
		}		
	}
	function quickSet(num){
		document.getElementById("next").value = num;
		document.getElementById("pre").submit();
	}
	
	setInterval(function() {
	var table = $('#example2').DataTable({
		"processing": true,
		"serverSide": true,
		"ajax": "detavannunirvahisi_zehn.php",
		"paging": true,
		"lengthChange": false,
		"searching": true,
		"ordering": false,
		"info": true,
		"autoWidth": true,
		"pageLength": 50,
		"dom": 'lrtip',
		"bDestroy": true
	});
	}, 2000);
	
	function resetman(){		
			return $.ajax({
				type: "Post",
				data:"stat=" + "1",
				url: "maruhondisi_gellalu_zehn.php",
			success: function (html) {
			 console.log(html);
			  return false;
			  },
			  error: function (e) {}
		});
	}
	function unsetman(){
			resetman().always(function(){
				location.reload();
			});
	}
	
	function updateActivePeriod(serverTime) {
		var epoch = Math.floor(Number(serverTime));
		var date = new Date(epoch * 1000);
		var dayStart = Date.UTC(date.getUTCFullYear(), date.getUTCMonth(), date.getUTCDate()) / 1000;
		var sequence = Math.floor((epoch - dayStart) / 30) + 1;
		var ymd = String(date.getUTCFullYear())
			+ String(date.getUTCMonth() + 1).padStart(2, '0')
			+ String(date.getUTCDate()).padStart(2, '0');
		var periodId = ymd + '100' + String(5).padStart(2, '0') + String(sequence).padStart(4, '0');
		document.getElementById('activeperiodid').textContent = periodId;
		document.getElementById('periodid').value = periodId;
		document.getElementById('overrideperiodid').value = periodId;
	}

	function startTimer(serverTime) {
		updateActivePeriod(serverTime);
    var distance = 30 - serverTime % 30; // Change from 600 seconds to 30 seconds
    var interval = setInterval(function () {
        var i = distance / 60,
            n = distance % 60,
            o = n / 10,
            s = n % 10;
        var minutes = Math.floor(i);
        var seconds = ('0' + Math.floor(n)).slice(-2);
        var sec1 = (seconds % 100 - seconds % 10) / 10;
        var sec2 = seconds % 10;

        document.getElementById("demo").innerHTML = 
            "<span class='timer'>0" + Math.floor(minutes) + "</span>" +
            "<span>:</span>" +
            "<span class='timer'>" + seconds + "</span>";

	        distance--;
        if (distance === 0) {
            clearInterval(interval);
            fetchServerTime()
                .then(serverTime => {
                    console.log("Server Time (Unix Epoch):", serverTime);
                    startTimer(serverTime);
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }
    }, 1000);
}

	fetchServerTime()
		.then(serverTime => {
			console.log("Server Time (Unix Epoch):", serverTime);
			startTimer(serverTime);
		})
		.catch(error => {
			console.error('Error:', error);
		});
  </script>
  <script src="assets/admin-unified.js?v=20260720-8"></script>
</body>

</html>
