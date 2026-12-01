<?php
require_once 'auth.php';require_login();
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: skill_mastery.php');exit;}
$uid=current_user_id();$career=get_career($conn,$uid);if(!$career){header('Location: career.php');exit;}
$questions=$_SESSION['mastery_question_set']??[];$answers=$_POST['answers']??[];
if(!$questions){header('Location: skill_mastery.php');exit;}
$correct=0;$stats=[];
foreach($questions as $q){$sid=(string)($q['skill_id']??$q['skill_name']);$skill=$q['skill_name'];if(!isset($stats[$skill]))$stats[$skill]=['correct'=>0,'total'=>0];$stats[$skill]['total']++;$given=strtoupper(trim((string)($answers[$q['id']]??'')));$right=strtoupper(trim((string)$q['correct_answer']));if($given!==''&&$given===$right){$correct++;$stats[$skill]['correct']++;}}
$total=count($questions);$pct=$total?round($correct/$total*100):0;$skillScores=[];foreach($stats as $skill=>$v)$skillScores[$skill]=round($v['correct']/$v['total']*100);$json=json_encode($skillScores);
$s=$conn->prepare('INSERT INTO mastery_attempts(user_id,career_id,score,total_questions,percentage,skill_scores_json) VALUES(?,?,?,?,?,?)');
if(!$s){die('Database error while saving mastery result: '.h($conn->error));}
$careerId=(int)$career['id'];$scoreVal=(int)$correct;$totalVal=(int)$total;$pctVal=(float)$pct;$jsonVal=(string)$json;
$s->bind_param('iiiids',$uid,$careerId,$scoreVal,$totalVal,$pctVal,$jsonVal);$s->execute();
$_SESSION['mastery_result']=['score'=>$correct,'total'=>$total,'percentage'=>$pct,'skill_scores'=>$skillScores];
advance($conn,$uid,'mastery');header('Location: updated_skill_gap.php');exit;
?>
