<?php
include __DIR__ . '/serive/samparka.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    $forwarded = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? ''));
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || $forwarded === 'https';
    session_set_cookie_params(['lifetime'=>0, 'path'=>'/', 'secure'=>$secure, 'httponly'=>true, 'samesite'=>'Lax']);
    session_start();
}

$agentUserId = (int)($_SESSION['agent_user_id'] ?? 0);
$agentTokenHash = (string)($_SESSION['agent_token_hash'] ?? '');
$lastActivity = (int)($_SESSION['agent_last_activity'] ?? 0);
$agent = null;
if ($agentUserId > 0 && $agentTokenHash !== '' && $lastActivity > time() - 1800) {
    try {
        $stmt = $conn->prepare('SELECT s.mobile,s.owncode,s.akshinak FROM shonu_subjects s INNER JOIN tb_agent a ON a.userid=s.id AND a.status=1 WHERE s.id=? AND s.status=1 LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('i', $agentUserId);
            $stmt->execute();
            $mobile = null; $ownCode = null; $currentToken = null;
            $stmt->bind_result($mobile, $ownCode, $currentToken);
            if ($stmt->fetch() && hash_equals($agentTokenHash, hash('sha256', (string)$currentToken))) {
                $agent = ['mobile'=>(string)$mobile, 'owncode'=>(int)$ownCode];
                $_SESSION['agent_last_activity'] = time();
            }
            $stmt->close();
        }
    } catch (Throwable $error) {
        error_log('[agent dashboard] ' . $error->getMessage());
    }
}

if (!$agent) {
    unset($_SESSION['agent_user_id'], $_SESSION['agent_token_hash'], $_SESSION['agent_last_activity'], $_SESSION['agent_csrf']);
    ?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verifying agent access</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#050813;color:#e2e8f0;font:14px system-ui}.box{padding:30px;border:1px solid #27324a;border-radius:20px;background:#0f172ae8;text-align:center}.spin{width:34px;height:34px;margin:0 auto 16px;border:3px solid #334155;border-top-color:#22d3ee;border-radius:50%;animation:s .8s linear infinite}@keyframes s{to{transform:rotate(360deg)}}</style><div class="box"><div class="spin"></div><strong>Verifying your agent account…</strong><p id="status">Please wait.</p></div><script>(async function(){var status=document.getElementById('status'),token=localStorage.getItem('token');if(!token){location.replace('/#/login');return}try{var response=await fetch('/get_agent.php',{method:'POST',headers:{'Content-Type':'application/json','Authorization':'Bearer '+token},credentials:'same-origin',body:'{}'}),data=await response.json();if(response.ok&&data.res==='1'){location.replace('/agent_details.php?verified=1');return}status.textContent='This account is not an active agent.';setTimeout(function(){location.replace('/#/main')},1800)}catch(error){status.textContent='Unable to verify access. Please sign in again.';setTimeout(function(){location.replace('/#/login')},1800)}})();</script></html><?php
    exit;
}

$newDate = date('Y-m-d H:i:s', time() - 86400);
$owncode_og = (int)$agent['owncode'];
$agentMobile = (string)$agent['mobile'];
?>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>BDGWin Agent Performance</title>
  <link rel="stylesheet" href="vendors/mdi/css/materialdesignicons.min.css">
  <link rel="stylesheet" href="vendors/feather/feather.css">
  <link rel="stylesheet" href="vendors/base/vendor.bundle.base.css">
  <link rel="stylesheet" href="vendors/flag-icon-css/css/flag-icon.min.css"/>
  <link rel="stylesheet" href="vendors/font-awesome/css/font-awesome.min.css">
  <link rel="stylesheet" href="vendors/jquery-bar-rating/fontawesome-stars-o.css">
  <link rel="stylesheet" href="vendors/jquery-bar-rating/fontawesome-stars.css">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="plugins/datatables/dataTables.bootstrap.css">
  <link rel="stylesheet" href="admin/vendors/datatables/jquery.dataTables.min.css">
  <link rel="stylesheet" href="admin/vendors/datatables/fixedHeader.dataTables.min.css">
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
</head>
<body>
  <div class="container-scroller">
    <div class="container-fluid page-body-wrapper" style="padding-top: 0px;">
      <nav class="sidebar sidebar-offcanvas" id="sidebar">
        <div class="user-profile">
          <div class="user-image">
            <img src="images/faces/face28.png">
          </div>
          <div class="user-name">
              <?= htmlspecialchars($agentMobile, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
          </div>
          <div class="user-designation">
              Verified Agent
          </div>
        </div>
        <?php include 'compass.php';?>
      </nav>
      <div class="main-panel">
        <div class="content-wrapper">
			<div class="row">
				<div class="box-header box-header2 align-middle">
					<div class="col-xs-6 text-right">
					<h3 class="box-title"><?php 
						if(isset($_GET['msg'])=="updt") 
						{ ?>
						<font size="+1" color="#FF0000">Update Successfully...</font>
						<?php  } ?></h3>
					</div>
					<div class="col-sm-6">
						<div class="pull-right">&nbsp;</div>
					</div>		  
				</div>
			</div>
          <div class="row">
            <div class="col-sm-12 mb-4 mb-xl-0">
              <h4 class="font-weight-bold text-dark">Agent Performance · Previous Day</h4>
            </div>
          </div> 		  		  		  			
		  <div class="row">
            <div class="col-sm-12">
				<form id="formID" name="formID" method="post" action="#" enctype="multipart/form-data">
					<div class="table-responsive">
						<table id="example1" class="table table-bordered table-striped">
							<thead>
								<tr>
									<th id="mob">Mobile</th>
									<th>Direct Deposit</th>
									<th>Team Deposit</th>
									<th>Direct Bet</th>
									<th>Team Bet</th>         
									<th>No. of betters</th>
									<th>Direct Withdraw</th>
									<th>Team Withdraw</th>
									<th>P/L Report</th>
									<th>Salary</th>
									<!--<th>Approve</th>-->
								</tr>
							</thead>
							<tbody>							
								<?php 
									$query=mysqli_query($conn,"SELECT userid, salary FROM `dailysalary` WHERE salary > 0 && DATE(`createdate`)=DATE('".$newDate."') && `userid` IN (SELECT id FROM `shonu_subjects` WHERE code = $owncode_og) ORDER BY macau DESC");
									$i=0; 
									while($row = mysqli_fetch_array($query)){
										$i++;
								?>
									<tr>
										<td>
											<?php 
												$userid = $row['userid'];
												$mob=mysqli_query($conn,"SELECT mobile, owncode FROM `shonu_subjects` WHERE id = $userid");
												$mobrow = mysqli_fetch_array($mob);
												$owncode = $mobrow['owncode'];
												$mobile = $mobrow['mobile'];
												echo $mobile;
											?>
										</td>
										<td>
											<?php
												$mob=mysqli_query($conn,"SELECT SUM(motta) as tomo FROM thevani WHERE balakedara = $userid and `sthiti`='1' && DATE(`dinankavannuracisi`)=DATE('".$newDate."')");
												$mobrow = mysqli_fetch_array($mob);
												if($mobrow['tomo'] == null){
													echo 0;
												}
												else{
													echo $mobrow['tomo'];
												}												
											?>
										</td>
										<td>
											<?php
												$mob=mysqli_query($conn,"SELECT SUM(motta) as tomo FROM thevani WHERE balakedara IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') and `sthiti`='1' && DATE(`dinankavannuracisi`)=DATE('".$newDate."')");
												$mobrow = mysqli_fetch_array($mob);
												if($mobrow['tomo'] == null){
													echo 0;
												}
												else{
													echo $mobrow['tomo'];
												}
											?>
										</td>
										<td>
											<?php
												$selectbetting_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet from `bajikattuttate` where `byabaharkarta`='".$userid."' && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_1 = $selectbettingar_o['tbet'];
												
												$selectbetting_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet from `bajikattuttate_drei` where `byabaharkarta`='".$userid."' && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_3 = $selectbettingar_o['tbet'];
												
												$selectbetting_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet from `bajikattuttate_funf` where `byabaharkarta`='".$userid."' && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_5 = $selectbettingar_o['tbet'];
												
												$selectbetting_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet from `bajikattuttate_zehn` where `byabaharkarta`='".$userid."' && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_10 = $selectbettingar_o['tbet'];

												$selectbetting_one_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_one from `bajikattuttate_aidudi` where `byabaharkarta`='".$userid."' && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_1 = $selectbettingar_one_o['tbet_one'];
												
												$selectbetting_one_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_one from `bajikattuttate_aidudi_drei` where `byabaharkarta`='".$userid."' && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_3 = $selectbettingar_one_o['tbet_one'];
												
												$selectbetting_one_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_one from `bajikattuttate_aidudi_funf` where `byabaharkarta`='".$userid."' && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_5 = $selectbettingar_one_o['tbet_one'];
												
												$selectbetting_one_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_one from `bajikattuttate_aidudi_zehn` where `byabaharkarta`='".$userid."' && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_10 = $selectbettingar_one_o['tbet_one'];

												$selectbetting_ten_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_ten from `bajikattuttate_kemuru` where `byabaharkarta`='".$userid."' && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_1 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_ten_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_ten from `bajikattuttate_kemuru_drei` where `byabaharkarta`='".$userid."' && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_3 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_ten_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_ten from `bajikattuttate_kemuru_funf` where `byabaharkarta`='".$userid."' && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_5 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_ten_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_ten from `bajikattuttate_kemuru_zehn` where `byabaharkarta`='".$userid."' && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_10 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_av = mysqli_query($conn,"select SUM(`amount`) as tbet_av from `crashbetrecord` where `username`='".$mobile."' && DATE(`time`)=DATE('".$newDate."')");
												$selectbettingar_av = mysqli_fetch_array($selectbetting_av);
												$tbet_av = $selectbettingar_av['tbet_av'];
												
												$total_tbet_o = $tbet_wg_1 + $tbet_wg_3 + $tbet_wg_5 + $tbet_wg_10 + $tbet_5d_1 + $tbet_5d_3 + $tbet_5d_5 + $tbet_5d_10 + $tbet_k3_1 + $tbet_k3_3 + $tbet_k3_5 + $tbet_k3_10 + $tbet_av;
												echo $total_tbet_o;
											?>
										</td>
										<td>
											<?php
												$selectbetting_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet from `bajikattuttate` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_1 = $selectbettingar_o['tbet'];
												
												$selectbetting_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet from `bajikattuttate_drei` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_3 = $selectbettingar_o['tbet'];
												
												$selectbetting_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet from `bajikattuttate_funf` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_5 = $selectbettingar_o['tbet'];
												
												$selectbetting_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet from `bajikattuttate_zehn` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_10 = $selectbettingar_o['tbet'];

												$selectbetting_one_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_one from `bajikattuttate_aidudi` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_1 = $selectbettingar_one_o['tbet_one'];
												
												$selectbetting_one_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_one from `bajikattuttate_aidudi_drei` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_3 = $selectbettingar_one_o['tbet_one'];
												
												$selectbetting_one_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_one from `bajikattuttate_aidudi_funf` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_5 = $selectbettingar_one_o['tbet_one'];
												
												$selectbetting_one_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_one from `bajikattuttate_aidudi_zehn` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_10 = $selectbettingar_one_o['tbet_one'];

												$selectbetting_ten_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_ten from `bajikattuttate_kemuru` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_1 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_ten_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_ten from `bajikattuttate_kemuru_drei` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_3 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_ten_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_ten from `bajikattuttate_kemuru_funf` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_5 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_ten_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_ten from `bajikattuttate_kemuru_zehn` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_10 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_av = mysqli_query($conn,"select SUM(`amount`) as tbet_av from `crashbetrecord` where `username` IN (SELECT mobile FROM shonu_subjects WHERE code = '$owncode') && DATE(`time`)=DATE('".$newDate."')");
												$selectbettingar_av = mysqli_fetch_array($selectbetting_av);
												$tbet_av = $selectbettingar_av['tbet_av'];
												
												$total_tbet_o_og = $tbet_wg_1 + $tbet_wg_3 + $tbet_wg_5 + $tbet_wg_10 + $tbet_5d_1 + $tbet_5d_3 + $tbet_5d_5 + $tbet_5d_10 + $tbet_k3_1 + $tbet_k3_3 + $tbet_k3_5 + $tbet_k3_10 + $tbet_av;
												echo $total_tbet_o_og;
											?>
										</td>
										<td>
											<?php
												$selectbetting_o = mysqli_query($conn,"select COUNT(DISTINCT `byabaharkarta`) as tbet from `bajikattuttate` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_1 = $selectbettingar_o['tbet'];
												
												$selectbetting_o = mysqli_query($conn,"select COUNT(DISTINCT `byabaharkarta`) as tbet from `bajikattuttate_drei` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_3 = $selectbettingar_o['tbet'];
												
												$selectbetting_o = mysqli_query($conn,"select COUNT(DISTINCT `byabaharkarta`) as tbet from `bajikattuttate_funf` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_5 = $selectbettingar_o['tbet'];
												
												$selectbetting_o = mysqli_query($conn,"select COUNT(DISTINCT `byabaharkarta`) as tbet from `bajikattuttate_zehn` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_10 = $selectbettingar_o['tbet'];

												$selectbetting_one_o = mysqli_query($conn,"select COUNT(DISTINCT `byabaharkarta`) as tbet_one from `bajikattuttate_aidudi` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_1 = $selectbettingar_one_o['tbet_one'];
												
												$selectbetting_one_o = mysqli_query($conn,"select COUNT(DISTINCT `byabaharkarta`) as tbet_one from `bajikattuttate_aidudi_drei` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_3 = $selectbettingar_one_o['tbet_one'];
												
												$selectbetting_one_o = mysqli_query($conn,"select COUNT(DISTINCT `byabaharkarta`) as tbet_one from `bajikattuttate_aidudi_funf` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_5 = $selectbettingar_one_o['tbet_one'];
												
												$selectbetting_one_o = mysqli_query($conn,"select COUNT(DISTINCT `byabaharkarta`) as tbet_one from `bajikattuttate_aidudi_zehn` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_10 = $selectbettingar_one_o['tbet_one'];

												$selectbetting_ten_o = mysqli_query($conn,"select COUNT(DISTINCT `byabaharkarta`) as tbet_ten from `bajikattuttate_kemuru` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_1 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_ten_o = mysqli_query($conn,"select COUNT(DISTINCT `byabaharkarta`) as tbet_ten from `bajikattuttate_kemuru_drei` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_3 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_ten_o = mysqli_query($conn,"select COUNT(DISTINCT `byabaharkarta`) as tbet_ten from `bajikattuttate_kemuru_funf` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_5 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_ten_o = mysqli_query($conn,"select COUNT(DISTINCT `byabaharkarta`) as tbet_ten from `bajikattuttate_kemuru_zehn` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."')");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_10 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_av = mysqli_query($conn,"select COUNT(DISTINCT `username`) as tbet_av from `crashbetrecord` where `username` IN (SELECT mobile FROM shonu_subjects WHERE code = '$owncode') && DATE(`time`)=DATE('".$newDate."')");
												$selectbettingar_av = mysqli_fetch_array($selectbetting_av);
												$tbet_av = $selectbettingar_av['tbet_av'];
												
												$total_tbet_o = $tbet_wg_1 + $tbet_wg_3 + $tbet_wg_5 + $tbet_wg_10 + $tbet_5d_1 + $tbet_5d_3 + $tbet_5d_5 + $tbet_5d_10 + $tbet_k3_1 + $tbet_k3_3 + $tbet_k3_5 + $tbet_k3_10 + $tbet_av;
												echo $total_tbet_o;
											?>
										</td>
										<td>
											<?php
												$mob=mysqli_query($conn,"SELECT SUM(motta) as tomo FROM hintegedukolli WHERE balakedara = $userid and `sthiti`='1' && DATE(`dinankavannuracisi`)=DATE('".$newDate."')");
												$mobrow = mysqli_fetch_array($mob);
												if($mobrow['tomo'] == null){
													echo 0;
												}
												else{
													echo $mobrow['tomo'];
												}
											?>
										</td>
										<td>
											<?php
												$mob=mysqli_query($conn,"SELECT SUM(motta) as tomo FROM hintegedukolli WHERE balakedara IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') and `sthiti`='1' && DATE(`dinankavannuracisi`)=DATE('".$newDate."')");
												$mobrow = mysqli_fetch_array($mob);
												if($mobrow['tomo'] == null){
													echo 0;
												}
												else{
													echo $mobrow['tomo'];
												}
											?>
										</td>
										<td>
											<?php
												$selectbetting_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet from `bajikattuttate` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."') && `phalaphala`='gagner'");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_1 = $selectbettingar_o['tbet'];
												
												$selectbetting_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet from `bajikattuttate_drei` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."') && `phalaphala`='gagner'");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_3 = $selectbettingar_o['tbet'];
												
												$selectbetting_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet from `bajikattuttate_funf` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."') && `phalaphala`='gagner'");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_5 = $selectbettingar_o['tbet'];
												
												$selectbetting_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet from `bajikattuttate_zehn` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."') && `phalaphala`='gagner'");
												$selectbettingar_o = mysqli_fetch_array($selectbetting_o);
												$tbet_wg_10 = $selectbettingar_o['tbet'];

												$selectbetting_one_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_one from `bajikattuttate_aidudi` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."') && `phalaphala`='gagner'");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_1 = $selectbettingar_one_o['tbet_one'];
												
												$selectbetting_one_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_one from `bajikattuttate_aidudi_drei` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."') && `phalaphala`='gagner'");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_3 = $selectbettingar_one_o['tbet_one'];
												
												$selectbetting_one_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_one from `bajikattuttate_aidudi_funf` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."') && `phalaphala`='gagner'");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_5 = $selectbettingar_one_o['tbet_one'];
												
												$selectbetting_one_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_one from `bajikattuttate_aidudi_zehn` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."') && `phalaphala`='gagner'");
												$selectbettingar_one_o = mysqli_fetch_array($selectbetting_one_o);
												$tbet_5d_10 = $selectbettingar_one_o['tbet_one'];

												$selectbetting_ten_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_ten from `bajikattuttate_kemuru` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."') && `phalaphala`='gagner'");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_1 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_ten_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_ten from `bajikattuttate_kemuru_drei` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."') && `phalaphala`='gagner'");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_3 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_ten_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_ten from `bajikattuttate_kemuru_funf` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."') && `phalaphala`='gagner'");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_5 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_ten_o = mysqli_query($conn,"select SUM(`ketebida`) as tbet_ten from `bajikattuttate_kemuru_zehn` where `byabaharkarta` IN (SELECT id FROM shonu_subjects WHERE code = '$owncode') && DATE(`tiarikala`)=DATE('".$newDate."') && `phalaphala`='gagner'");
												$selectbettingar_ten_o = mysqli_fetch_array($selectbetting_ten_o);
												$tbet_k3_10 = $selectbettingar_ten_o['tbet_ten'];
												
												$selectbetting_av = mysqli_query($conn,"select SUM(`amount`) as tbet_av from `crashbetrecord` where `username` IN (SELECT mobile FROM shonu_subjects WHERE code = '$owncode') && DATE(`time`)=DATE('".$newDate."') && `status`='success'");
												$selectbettingar_av = mysqli_fetch_array($selectbetting_av);
												$tbet_av = $selectbettingar_av['tbet_av'];
												
												$total_tbet_o_1 = $tbet_wg_1 + $tbet_wg_3 + $tbet_wg_5 + $tbet_wg_10 + $tbet_5d_1 + $tbet_5d_3 + $tbet_5d_5 + $tbet_5d_10 + $tbet_k3_1 + $tbet_k3_3 + $tbet_k3_5 + $tbet_k3_10 + $tbet_av;
												echo $total_tbet_o_og - $total_tbet_o_1;
											?>
										</td>
										<td>
											<?php
												$aid = $userid;
												$motta = $row['salary'];
												//echo $row['salary'].'&nbsp;<a href="javascript:void(0);" onClick="edita('.$aid.','.$mobile.','.$motta.')" class="text-aqua" title="Salary"><i class="fa fa-edit"></i></a>';
												echo $row['salary'];
											?>
										</td>
										<!--<td>
											<?php
												$aid = $userid;
												$motta = $row['salary'];
												echo '<a href="javascript:void(0);" onClick="edit('.$aid.','.$mobile.','.$motta.')" class="text-aqua" title="Approve">Pay</a>';
											?>
										</td>-->
									</tr>
								<?php 
									}
								?>
							</tbody>
						</table>
					</div>
				</form>			  			  
            </div>			
          </div>		  
		</div>
		<footer class="footer">
			<div class="d-sm-flex justify-content-center justify-content-sm-between">
				<span class="text-muted d-block text-center text-sm-left d-sm-inline-block">Copyright © BDGWin</span>
			</div>
		</footer>
      </div>     
    </div>
  </div>  
  <script src="vendors/base/vendor.bundle.base.js"></script>
  <script src="admin/js/off-canvas.js"></script>
  <script src="admin/js/hoverable-collapse.js"></script>
  <script src="admin/js/template.js"></script>
  <script src="vendors/chart.js/Chart.min.js"></script>
  <script src="vendors/jquery-bar-rating/jquery.barrating.min.js"></script>
  <script src="admin/js/dashboard.js"></script>
  <script src="admin/vendors/datatables/jquery.dataTables.min.js"></script>
  <script>
	$(function () {
		var table = $('#example1').DataTable({			
			"paging": true,
			"lengthChange": false,
			"searching": true,
			"ordering": false,
			"info": true,
			"autoWidth": true,
			"pageLength": 50,
			"dom": 'lrtip'
		});
	 $('#example1 thead th').each(function () {
        var title = $(this).text();
        if (title === 'Mobile' || title === 'Cust ID') {
          $(this).html(title + ' <input type="text" class="col-search-input" placeholder="Search ' + title + '" />');
        }
      });

      // Apply the search
      table.columns().every(function () {
        var column = this;
        $('input', this.header()).on('keyup change', function () {
          if (column.search() !== this.value) {
            column.search(this.value).draw();
          }
        });
      });
    });
  </script>
</body>

</html>
