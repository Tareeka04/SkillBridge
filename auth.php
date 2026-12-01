<?php
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}
require_once __DIR__ . '/db.php';

function require_login() {
    if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
}
function current_user_id() { return (int)($_SESSION['user_id'] ?? 0); }
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function flow_steps($current = 'assessment') {
    $steps = [
        ['assessment','Assessment','assessment.php'],
        ['skill_gap','Skill Gap','skill_gap.php'],
        ['roadmap','Roadmap','roadmap.php'],
        ['resources','Resources','learning_resources.php'],
        ['practice','Practice','practice_challenges.php'],
        ['mastery','Mastery Check','skill_mastery.php'],
        ['updated_gap','Updated Gap','updated_skill_gap.php'],
        ['readiness','Readiness','career_readiness.php'],
        ['launchpad','Launchpad','career_launchpad.php']
    ];
    $idx = step_index($current);
    echo '<div class="stepper">';
    foreach ($steps as $i => $s) {
        $cl = $i < $idx ? 'done' : ($i === $idx ? 'active' : '');
        echo '<div class="step '.h($cl).'"><div class="step-dot"></div><span>'.h($s[1]).'</span></div>';
    }
    echo '</div>';
}

function step_index($step) {
    $steps = ['assessment','skill_gap','roadmap','resources','practice','mastery','updated_gap','readiness','launchpad'];
    $i = array_search($step, $steps, true);
    return $i === false ? 0 : $i;
}

function get_career($conn, $uid) {
    $s = $conn->prepare('SELECT c.*, uc.current_flow_step FROM user_careers uc JOIN careers c ON c.id=uc.career_id WHERE uc.user_id=? LIMIT 1');
    if (!$s) return null;
    $s->bind_param('i', $uid); $s->execute();
    return $s->get_result()->fetch_assoc();
}

function set_flow($conn, $uid, $step) {
    $s = $conn->prepare('UPDATE user_careers SET current_flow_step=? WHERE user_id=?');
    if ($s) { $s->bind_param('si', $step, $uid); $s->execute(); }
}

function gate($conn, $uid, $required) {
    $c = get_career($conn, $uid);
    if (!$c) { header('Location: career.php'); exit; }
    return $c;
}

function advance($conn, $uid, $from) {
    $next = [
        'assessment'=>'skill_gap','skill_gap'=>'roadmap','roadmap'=>'resources',
        'resources'=>'practice','practice'=>'mastery','mastery'=>'updated_gap',
        'updated_gap'=>'readiness','readiness'=>'launchpad'
    ];
    if (isset($next[$from])) set_flow($conn, $uid, $next[$from]);
}

function latest_assessment($conn, $uid, $careerId) {
    $s = $conn->prepare('SELECT * FROM assessment_attempts WHERE user_id=? AND career_id=? ORDER BY id DESC LIMIT 1');
    if (!$s) return null;
    $s->bind_param('ii', $uid, $careerId); $s->execute();
    $row = $s->get_result()->fetch_assoc();
    if ($row && !empty($row['skill_scores_json'])) {
        $decoded = json_decode($row['skill_scores_json'], true);
        $row['_skill_scores'] = is_array($decoded) ? $decoded : [];
    } else $row['_skill_scores'] = [];
    return $row;
}

function latest_mastery($conn, $uid, $careerId) {
    $s = $conn->prepare('SELECT * FROM mastery_attempts WHERE user_id=? AND career_id=? ORDER BY id DESC LIMIT 1');
    if (!$s) return null;
    $s->bind_param('ii', $uid, $careerId); $s->execute();
    $row = $s->get_result()->fetch_assoc();
    if ($row && !empty($row['skill_scores_json'])) {
        $decoded = json_decode($row['skill_scores_json'], true);
        $row['_skill_scores'] = is_array($decoded) ? $decoded : [];
    } else $row['_skill_scores'] = [];
    return $row;
}

function practice_stats($conn, $uid, $careerId) {
    $total = 0; $passed = 0;
    $s = $conn->prepare('SELECT COUNT(*) n FROM practice_challenges WHERE career_id=?');
    if ($s) { $s->bind_param('i',$careerId); $s->execute(); $total=(int)($s->get_result()->fetch_assoc()['n']??0); }
    $s = $conn->prepare("SELECT COUNT(DISTINCT pc.id) n FROM practice_challenges pc JOIN challenge_submissions cs ON cs.challenge_id=pc.id AND cs.user_id=? WHERE pc.career_id=? AND cs.score>=70");
    if ($s) { $s->bind_param('ii',$uid,$careerId); $s->execute(); $passed=(int)($s->get_result()->fetch_assoc()['n']??0); }
    return ['total'=>$total,'passed'=>$passed,'percentage'=>$total?round($passed/$total*100):0];
}

function fallback_mastery_question($skillName, $n) {
    $skill = strtolower($skillName);
    $action = 'apply the '.$skill.' technique to solve a realistic project requirement';
    if (stripos($skillName,'SQL') !== false) $action='write a query that filters, joins and summarizes the required records';
    elseif (stripos($skillName,'Excel') !== false) $action='clean the sheet and use formulas or a PivotTable to summarize the data';
    elseif (stripos($skillName,'Python') !== false) $action='write and test a Python solution that transforms the input into the required output';
    elseif (stripos($skillName,'Statistics') !== false) $action='select an appropriate statistical measure and interpret it for the given data';
    elseif (stripos($skillName,'Power BI') !== false || stripos($skillName,'Visualization') !== false) $action='choose an appropriate visual and explain the insight it communicates';
    elseif (stripos($skillName,'Machine Learning') !== false) $action='choose a suitable model, train it and evaluate it on unseen data';
    elseif (stripos($skillName,'Deep Learning') !== false) $action='select an appropriate neural-network architecture and evaluate its performance';
    elseif (stripos($skillName,'Mathematics') !== false) $action='use the relevant mathematical relationship to justify the model result';
    elseif (stripos($skillName,'Deployment') !== false) $action='package the model behind a reliable API and monitor it after deployment';
    elseif (stripos($skillName,'AWS') !== false) $action='select an AWS service that fits the workload and configure least-privilege access';
    elseif (stripos($skillName,'Networking') !== false) $action='diagnose packet flow and identify the correct network component or protocol';
    elseif (stripos($skillName,'Linux') !== false) $action='use the appropriate shell command to inspect and manage the system';
    elseif (stripos($skillName,'DevOps') !== false) $action='automate build, test and deployment steps in a repeatable pipeline';
    elseif (stripos($skillName,'Security') !== false || stripos($skillName,'Cybersecurity') !== false) $action='identify the risk, reduce exposure and verify the security control';
    elseif (stripos($skillName,'HTML') !== false) $action='structure the page with semantic HTML and accessible form elements';
    elseif (stripos($skillName,'JavaScript') !== false) $action='validate user input and update the page using JavaScript without reloading';
    elseif (stripos($skillName,'PHP') !== false) $action='validate server-side input and safely process it with PHP';
    elseif (stripos($skillName,'MySQL') !== false) $action='design a normalized table and retrieve the required records efficiently';
    elseif (stripos($skillName,'API') !== false) $action='design or consume an HTTP endpoint with appropriate status codes and JSON';
    elseif (stripos($skillName,'Ethical Hacking') !== false) $action='perform authorized reconnaissance and document the discovered weakness responsibly';
    elseif (stripos($skillName,'Security Tools') !== false) $action='select a security tool and interpret its evidence before recommending a fix';
    return [
        'id'=>'fallback_'.$n,
        'skill_name'=>$skillName,
        'question'=>'Scenario '.$n.': In a real project, which action best demonstrates practical '.$skillName.' ability?',
        'option_a'=>ucfirst($action).'.',
        'option_b'=>'Change the interface theme without analyzing the technical requirement.',
        'option_c'=>'Skip validation and assume the first result is correct.',
        'option_d'=>'Remove the data or system component instead of solving the requirement.',
        'correct_answer'=>'A',
        '_fallback'=>true
    ];
}

function shuffle_mastery_options($q) {
    $pairs=[['A',$q['option_a']],['B',$q['option_b']],['C',$q['option_c']],['D',$q['option_d']]];
    $correct=strtoupper((string)$q['correct_answer']); $correctText='';
    foreach($pairs as $pair) if($pair[0]===$correct) {$correctText=$pair[1];break;}
    shuffle($pairs); $letters=['A','B','C','D'];
    foreach($pairs as $i=>$pair){$q['option_'.strtolower($letters[$i])]=$pair[1];if($pair[1]===$correctText)$q['correct_answer']=$letters[$i];}
    return $q;
}

function get_mastery_questions($conn, $careerId, $skills, $assessmentQuestions = []) {
    $assessmentTexts=[];
    foreach ($assessmentQuestions as $q) $assessmentTexts[mb_strtolower(trim($q['question']??''))]=true;
    $out=[];
    $s=$conn->prepare('SELECT mq.*, cs.skill_name, cs.skill_order FROM mastery_questions mq JOIN career_skills cs ON cs.id=mq.skill_id WHERE mq.career_id=? ORDER BY cs.skill_order,mq.id');
    $db=[];
    if ($s) { $s->bind_param('i',$careerId); $s->execute(); foreach($s->get_result() as $q){ $key=mb_strtolower(trim($q['question']??'')); if($key!=='' && !isset($assessmentTexts[$key])) $db[$q['skill_id']][]=$q; } }
    $n=1;
    foreach($skills as $sk){
        $sid=(int)$sk['id'];
        $list=$db[$sid]??[];
        $take=0;
        foreach($list as $q){ if($take>=2) break; $out[]=shuffle_mastery_options($q); $take++; }
        if($take<2) $out[]=shuffle_mastery_options(fallback_mastery_question($sk['skill_name'],$n++));
    }
    return $out;
}
?>
