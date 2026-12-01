<?php
require_once 'auth.php';require_login();
$uid=current_user_id();$career=get_career($conn,$uid);if(!$career){header('Location: career.php');exit;}
$a=latest_assessment($conn,$uid,(int)$career['id']);if(!$a){header('Location: assessment.php');exit;}
$p=practice_stats($conn,$uid,(int)$career['id']);
if($p['passed'] < $p['total']) { header('Location: practice_challenges.php');exit; }
$s=$conn->prepare('SELECT * FROM career_skills WHERE career_id=? ORDER BY skill_order,id');$s->bind_param('i',$career['id']);$s->execute();$skills=$s->get_result()->fetch_all(MYSQLI_ASSOC);
$as=[];$qst=$conn->prepare('SELECT * FROM assessment_questions WHERE career_id=? ORDER BY id');$qst->bind_param('i',$career['id']);$qst->execute();$as=$qst->get_result()->fetch_all(MYSQLI_ASSOC);
$questions=get_mastery_questions($conn,(int)$career['id'],$skills,$as);
$_SESSION['mastery_question_set']=$questions;
$page_title='Skill Mastery Check';require 'header.php';require 'flow_ui.php';flow_steps('mastery');
?>
<div class="row justify-content-center"><div class="col-xl-9"><div class="cardx mb-3"><div class="text-primary small fw-bold text-uppercase">Step 6 · Post-practice validation</div><h1 class="section-title">Skill Mastery Check</h1><p class="muted mb-2">These questions validate what you learned and practiced. They are intentionally different from your starting assessment.</p><div class="alert alert-light border mb-0"><strong>Why this matters:</strong> your first score measures baseline knowledge; this score measures improvement after learning and practice.</div></div>
<form action="process_mastery.php" method="post">
<?php foreach($questions as $i=>$q):?><div class="question-card"><div class="d-flex justify-content-between"><span class="badge text-bg-light"><?=h($q['skill_name'])?></span><span class="muted small">Q<?=$i+1?> / <?=count($questions)?></span></div><h5 class="fw-bold mt-3"><?=h($q['question'])?></h5><?php foreach(['A'=>'option_a','B'=>'option_b','C'=>'option_c','D'=>'option_d'] as $l=>$f):?><label class="option-card"><input type="radio" name="answers[<?=h($q['id'])?>]" value="<?=$l?>" required> <strong><?=$l?>.</strong> <?=h($q[$f])?></label><?php endforeach;?></div><?php endforeach;?>
<button class="btn btn-primary btn-lg w-100 py-3">Submit mastery check <i class="bi bi-patch-check"></i></button></form></div></div>
<?php require 'footer.php';?>
