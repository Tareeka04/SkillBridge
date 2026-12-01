<?php
require_once 'auth.php';
require_login();
$uid=current_user_id();
$career=get_career($conn,$uid);
if(!$career){header('Location: career.php');exit;}
$a=latest_assessment($conn,$uid,(int)$career['id']);
if(!$a){header('Location: assessment.php');exit;}
$scores=$a['_skill_scores'];
$s=$conn->prepare('SELECT * FROM career_skills WHERE career_id=? ORDER BY skill_order,id');
$s->bind_param('i',$career['id']);$s->execute();$skills=$s->get_result()->fetch_all(MYSQLI_ASSOC);
$overall=(float)($a['percentage']??0);
$page_title='Skill Gap Analysis';require 'header.php';require 'flow_ui.php';flow_steps('skill_gap');
?>
<div class="mb-4"><div class="text-primary small fw-bold text-uppercase">Step 2</div><h1 class="section-title">Your skill gap map</h1><p class="muted">Your original assessment is preserved. SkillBridge now identifies what to improve for <strong><?=h($career['career_name'])?></strong>.</p></div>
<div class="cardx mb-4"><div class="d-flex justify-content-between"><span class="muted">Original assessment</span><strong><?=round($overall)?>%</strong></div><div class="progress mt-2"><div class="progress-bar" style="width:<?=min(100,max(0,$overall))?>%"></div></div></div>
<div class="row g-3">
<?php foreach($skills as $sk): $name=$sk['skill_name'];$score=(int)($scores[$name]??0);if(is_array($scores[$name]??null))$score=(int)($scores[$name]['percentage']??0);$target=(int)$sk['required_percentage'];$gap=max(0,$target-$score);$status=$gap===0?'On target':($score>=50?'Focus area':'Priority gap');$cls=$gap===0?'status-good':($score>=50?'status-warn':'status-bad');?>
<div class="col-md-6"><div class="cardx h-100"><div class="d-flex justify-content-between"><div><h5 class="fw-bold mb-1"><?=h($name)?></h5><span class="status <?=$cls?>"><?=$status?></span></div><div class="text-end"><div class="fs-4 fw-800"><?=$score?>%</div><div class="muted small">target <?=$target?>%</div></div></div><div class="progress mt-3"><div class="progress-bar" style="width:<?=min(100,$score)?>%"></div></div><div class="small muted mt-2"><?= $gap?'Gap '.$gap.' points':'Benchmark met'?></div></div></div>
<?php endforeach;?></div>
<div class="cardx mt-4"><h5 class="fw-bold">What happens next?</h5><p class="muted">Your gaps become a personalized roadmap. Learning and practical validation will raise your career-readiness score without changing your original assessment.</p><a href="roadmap.php" class="btn btn-primary">Build my roadmap <i class="bi bi-arrow-right"></i></a></div>
<?php require 'footer.php'; ?>
