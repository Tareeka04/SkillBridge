<?php
require_once 'auth.php';
require_login();
$uid=current_user_id();
$career=get_career($conn,$uid);
if(!$career){header('Location: career.php');exit;}
$cid=(int)$career['id'];
$a=latest_assessment($conn,$uid,$cid);
$m=latest_mastery($conn,$uid,$cid);
$p=practice_stats($conn,$uid,$cid);
if(!$a){header('Location: assessment.php');exit;}
$as=$a['_skill_scores'];$ms=$m['_skill_scores']??[];
$s=$conn->prepare('SELECT * FROM career_skills WHERE career_id=? ORDER BY skill_order,id');
$s->bind_param('i',$cid);$s->execute();$skills=$s->get_result()->fetch_all(MYSQLI_ASSOC);
$sum=0;foreach($skills as $sk){$v=(float)($ms[$sk['skill_name']]??$as[$sk['skill_name']]??0);if(is_array($v))$v=(float)($v['percentage']??0);$sum+=min(100,$sk['required_percentage']>0?round($v/$sk['required_percentage']*100):0);} 
$skillReadiness=count($skills)?round($sum/count($skills)):0;
$readiness=min(100,round($a['percentage']*.20+$p['percentage']*.30+$skillReadiness*.50));advance($conn,$uid,'readiness');
$careerName=$career['career_name'];
$userRow=$conn->query("SELECT * FROM users WHERE id=".(int)$uid)->fetch_assoc();
$userName=$userRow['full_name']??$userRow['name']??'SkillBridge Learner';
$interview=[
'Data Analyst'=>[
 ['q'=>'Walk me through a dashboard you built. Which business question did it answer and why did you choose those visuals?','keys'=>['dashboard','kpi','visual','metric','insight','filter']],
 ['q'=>'A company reports that sales dropped by 20% this month. How would you investigate the reason?','keys'=>['sql','data','trend','segment','compare','kpi','source']],
 ['q'=>'How would you clean and validate a dataset before using it for analysis?','keys'=>['missing','duplicate','outlier','data type','validate','quality']],
 ['q'=>'Explain one SQL query you have used and what business result it helped you obtain.','keys'=>['select','join','where','group','aggregate','sql']],
 ['q'=>'How would you explain an analytical finding to a non-technical manager?','keys'=>['insight','simple','business','visual','recommendation','impact']]
],
'AI / ML Engineer'=>[
 ['q'=>'Explain an ML project you built and how you selected the model and evaluation metric.','keys'=>['model','feature','train','test','metric','accuracy','precision']],
 ['q'=>'How would you identify and reduce overfitting?','keys'=>['overfit','validation','regularization','cross','dropout','data']],
 ['q'=>'How would you deploy and monitor an ML model in production?','keys'=>['deploy','api','monitor','model','version','drift']],
 ['q'=>'How would you handle an imbalanced classification problem?','keys'=>['imbalance','precision','recall','f1','sampling','class']],
 ['q'=>'What would you check if a model performs well in testing but poorly after deployment?','keys'=>['drift','data','distribution','pipeline','monitor','feature']]
],
'Cloud Engineer'=>[
 ['q'=>'How would you design a highly available web application in the cloud?','keys'=>['load balancer','availability','instance','scaling','region','backup']],
 ['q'=>'How would you reduce cloud cost while keeping a service reliable?','keys'=>['cost','rightsizing','scaling','storage','monitor','instance']],
 ['q'=>'Explain how monitoring and alerts help maintain a production system.','keys'=>['monitor','alert','metric','log','cpu','availability']],
 ['q'=>'How would you secure access to cloud resources?','keys'=>['iam','least privilege','role','authentication','security','access']],
 ['q'=>'Describe a basic CI/CD pipeline for deploying a web application.','keys'=>['git','build','test','deploy','pipeline','automation']]
],
'Full Stack Developer'=>[
 ['q'=>'Explain how a browser request travels through your frontend, PHP backend and MySQL database.','keys'=>['http','request','php','server','mysql','response']],
 ['q'=>'How would you secure a login form and protect user input?','keys'=>['password','hash','session','sql injection','prepared','validation']],
 ['q'=>'How would you design and test an API for a new feature?','keys'=>['endpoint','json','request','response','status','test']],
 ['q'=>'Describe a difficult bug you fixed in a web project and how you found it.','keys'=>['debug','error','console','log','test','fix']],
 ['q'=>'How would you improve the performance of a slow PHP/MySQL application?','keys'=>['query','index','cache','database','optimize','load']]
],
'Cybersecurity Analyst'=>[
 ['q'=>'How would you investigate a suspected phishing incident?','keys'=>['email','link','log','header','isolate','report']],
 ['q'=>'What would you do after discovering a vulnerable service?','keys'=>['vulnerability','patch','risk','scan','isolate','update']],
 ['q'=>'How would you identify suspicious activity from system or network logs?','keys'=>['log','ip','pattern','authentication','alert','traffic']],
 ['q'=>'Explain the principle of least privilege with a practical example.','keys'=>['least privilege','access','role','permission','account','restrict']],
 ['q'=>'How would you document and communicate a security incident?','keys'=>['timeline','impact','evidence','action','report','containment']]
],
'Data Scientist'=>[
 ['q'=>'How would you select features and evaluate whether a model generalizes?','keys'=>['feature','train','test','validation','cross','metric']],
 ['q'=>'How would you explain a model result to a non-technical stakeholder?','keys'=>['simple','visual','feature','impact','business','insight']],
 ['q'=>'How would you detect data leakage before deployment?','keys'=>['leakage','train','test','feature','future','split']],
 ['q'=>'What steps would you take when a dataset contains missing values and outliers?','keys'=>['missing','outlier','impute','median','remove','validate']],
 ['q'=>'How would you compare two models and decide which one to use?','keys'=>['metric','validation','accuracy','precision','recall','generalize']]
]];
$qa=$interview[$careerName]??[['q'=>'Describe a project where you solved a real problem.','keys'=>['project','problem','solution']],['q'=>'How do you validate your solution?','keys'=>['test','validate','result']],['q'=>'How do you explain your approach to a stakeholder?','keys'=>['simple','business','impact']]];
$qs=array_map(fn($x)=>$x['q'],$qa);
$skillNames=implode(', ',array_map(fn($x)=>$x['skill_name'],$skills));
$summary="Aspiring {$careerName} | Career readiness: {$readiness}%\n\nI have completed the SkillBridge learning journey, including baseline assessment, targeted learning, practical challenges and a skill mastery check. My validated focus areas include {$skillNames}. I am building evidence through practical work and preparing my resume, portfolio and interviews for {$careerName} opportunities.";
$portfolioItems=[
'Project problem and target users clearly written','Solution and key features explained','Architecture or workflow diagram added','Technologies and tools listed','Screenshots or demo evidence included','Measurable result, learning or impact documented','GitHub repository cleaned with a professional README','Live demo or presentation link added where possible'];
$actionItems=['Resume updated with validated '.$careerName.' skills','Best project documented with problem, solution and technology','GitHub repository cleaned and README added','LinkedIn headline and About section aligned to target role','Role-specific interview questions practiced aloud','Two STAR-format project/behavioral stories prepared','Job applications tracker created','Weekly applications and interview preparation scheduled'];
$page_title='Career Launchpad';require 'header.php';require 'flow_ui.php';flow_steps('launchpad');
?>
<style>
.launch-card{background:linear-gradient(135deg,#312e81,#7c3aed);color:#fff;border-radius:28px;padding:38px;box-shadow:0 18px 45px rgba(76,29,149,.22)}
.cardx{background:#fff;border:1px solid #ebe8f5;border-radius:22px;padding:24px;box-shadow:0 8px 24px rgba(31,25,55,.05)}
.resource-icon{width:52px;height:52px;border-radius:16px;display:flex;align-items:center;justify-content:center;background:#f1edff;color:#6d28d9;font-size:24px}.muted{color:#6b7280}.fw-800{font-weight:800}.status-good{display:inline-block;background:#ecfdf5;color:#047857;border-radius:999px;padding:7px 12px;font-size:12px;font-weight:700}.check-row{display:flex;justify-content:space-between;align-items:center;padding:14px 0;border-bottom:1px solid #eeeaf7}.check-row:last-child{border-bottom:0}.stat-card{border-radius:18px;background:#faf9ff;padding:20px;border:1px solid #eeeaff}.stat-number{font-size:28px;font-weight:800;color:#4c1d95}.portfolio-progress{height:10px;border-radius:999px;background:#ede9fe;overflow:hidden}.portfolio-progress>div{height:100%;background:linear-gradient(90deg,#6d28d9,#a855f7);width:0;transition:.25s}.copy-feedback{min-height:22px;font-size:13px;margin-top:9px}.interview-q{padding:14px;border:1px solid #eeeaf7;border-radius:14px;margin-bottom:10px;background:#fcfbff}.simulator-shell{background:linear-gradient(180deg,#fbfaff,#fff);border:1px solid #e8e1f8;border-radius:22px;padding:22px}.sim-question{font-size:19px;font-weight:800;line-height:1.45}.sim-progress{height:8px;background:#eeeaf7;border-radius:99px;overflow:hidden}.sim-progress>div{height:100%;background:linear-gradient(90deg,#6d28d9,#a855f7);transition:.2s}.timer-pill{font-weight:800;border-radius:999px;padding:7px 12px;background:#f3e8ff;color:#6d28d9}.sim-feedback{min-height:25px}.certificate{display:none}.print-title{display:none}
@media print{ @page{size:A4 landscape;margin:0} html,body{width:297mm;height:210mm;background:#fff!important} body>*{display:none!important}.certificate{display:flex!important;width:297mm;height:210mm;box-sizing:border-box;align-items:center;justify-content:center;padding:8mm;background:#fff!important}.certificate-inner{width:100%;height:100%;border:8px double #6d28d9;padding:14mm;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;position:relative;box-sizing:border-box}.certificate-inner:before{content:'';position:absolute;inset:5mm;border:1px solid #c4b5fd;pointer-events:none}.certificate-kicker{letter-spacing:4px;font-size:12px;font-weight:800;color:#6d28d9}.certificate-name{font-size:32px;font-weight:900;margin:10px 0 4px}.certificate-career{font-size:25px;font-weight:800;color:#4c1d95}.certificate-readiness{font-size:52px;font-weight:900;margin:12px 0;color:#6d28d9}.certificate-meta{font-size:14px;line-height:1.7;max-width:760px}.certificate-skills{font-size:13px;margin-top:15px}.certificate-sign{margin-top:28px;font-size:11px;letter-spacing:1px}.print-only-hide{display:none!important}}
</style>
<section class="launch-card mb-4" id="launchPlan">
 <div class="print-title">SkillBridge Career Launch Plan — <?=h($careerName)?></div>
 <div class="row align-items-center"><div class="col-lg-8"><span class="badge text-bg-light mb-3">FINAL STAGE · <?=h(strtoupper($careerName))?> LAUNCHPAD</span><h1 class="fw-800">You are ready to turn skills into opportunities.</h1><p class="fs-5 mb-0">Your SkillBridge journey is complete. This launch plan converts your validated learning into concrete resume, portfolio, interview and job-search actions for a <strong><?=h($careerName)?></strong> role.</p></div><div class="col-lg-4 text-center"><div class="display-2 fw-800"><?=$readiness?>%</div><div>final career readiness</div><div class="small opacity-75 mt-2">Based on assessment, practical validation and mastery evidence</div></div></div>
</section>
<div class="row g-3 mb-4">
 <div class="col-md-4"><div class="cardx h-100"><div class="resource-icon"><i class="bi bi-file-earmark-person"></i></div><h5 class="fw-bold mt-3">Professional profile summary</h5><p class="muted">Generate a career-specific summary based on your validated SkillBridge journey.</p><button type="button" class="btn btn-outline-primary" id="copySummaryBtn"><i class="bi bi-copy"></i> Copy profile summary</button><div id="copyFeedback" class="copy-feedback muted" aria-live="polite"></div><textarea id="profileSummary" class="visually-hidden"><?=h($summary)?></textarea></div></div>
 <div class="col-md-4"><div class="cardx h-100"><div class="resource-icon"><i class="bi bi-mic"></i></div><h5 class="fw-bold mt-3">Interview simulator</h5><p class="muted">A five-question practice interview. Answer aloud or type your answer, use the timer, then get instant keyword-based feedback.</p><button type="button" class="btn btn-primary" id="startInterviewBtn"><i class="bi bi-play-circle"></i> Start interview</button><div class="simulator-shell mt-3 d-none" id="simulator"><div class="d-flex justify-content-between align-items-center mb-2"><span class="small fw-bold" id="simStep">Question 1 of 5</span><span class="timer-pill" id="simTimer">01:00</span></div><div class="sim-progress mb-3"><div id="simProgress" style="width:20%"></div></div><div class="sim-question" id="simQuestion"></div><textarea id="simAnswer" class="form-control mt-3" rows="5" placeholder="Type your answer here or answer aloud, then click Submit answer..."></textarea><div class="d-flex gap-2 mt-3"><button type="button" class="btn btn-primary" id="submitSimBtn">Submit answer</button><button type="button" class="btn btn-outline-secondary" id="skipSimBtn">Skip</button></div><div class="sim-feedback mt-3" id="simFeedback" aria-live="polite"></div></div><div class="d-none mt-3" id="simResult"><div class="stat-card"><div class="muted small">Interview practice score</div><div class="stat-number" id="simScore">0%</div><div class="small mt-2" id="simResultText"></div></div><button type="button" class="btn btn-outline-primary btn-sm mt-3" id="retrySimBtn">Practice again</button></div></div></div>
 <div class="col-md-4"><div class="cardx h-100"><div class="resource-icon"><i class="bi bi-briefcase"></i></div><h5 class="fw-bold mt-3">Portfolio readiness</h5><p class="muted">Build one strong <?=h($careerName)?> project page with evidence that a recruiter can understand quickly.</p><div class="d-flex justify-content-between small mb-2"><span>Portfolio completion</span><strong id="portfolioPercent">0%</strong></div><div class="portfolio-progress"><div id="portfolioBar"></div></div><a href="#portfolioChecklist" class="btn btn-sm btn-outline-primary mt-3">Open portfolio checklist <i class="bi bi-arrow-down"></i></a></div></div>
</div>
<div class="cardx mb-4" id="portfolioChecklist"><div class="d-flex flex-wrap justify-content-between gap-2"><div><h4 class="fw-bold mb-1">Portfolio ready checklist</h4><p class="muted mb-0">Complete these items to turn your strongest project into professional proof.</p></div><span class="status-good" id="portfolioStatus">Not started</span></div><div class="mt-3"><?php foreach($portfolioItems as $i=>$x):?><label class="check-row"><span><input class="portfolio-check me-2" type="checkbox" data-key="sb_portfolio_<?=$cid?>_<?=$i?>"> <?=h($x)?></span><i class="bi bi-folder-check text-success"></i></label><?php endforeach;?></div></div>
<div class="cardx mb-4"><div class="d-flex justify-content-between align-items-center gap-2"><div><h4 class="fw-bold mb-1">Your placement action plan</h4><p class="muted mb-0">Tick each action as you complete it. Progress is saved in this browser.</p></div><strong id="launchProgress" class="text-primary">0% complete</strong></div><div class="portfolio-progress mt-3 mb-2"><div id="launchProgressBar" style="width:0"></div></div><?php foreach($actionItems as $i=>$x):?><label class="check-row"><span><input class="launch-check me-2" type="checkbox" data-key="sb_launch_<?=$cid?>_<?=$i?>"> <?=h($x)?></span><i class="bi bi-check2-circle text-success"></i></label><?php endforeach;?></div>
<div class="cardx mb-4"><h4 class="fw-bold">Your validated evidence</h4><div class="row g-3"><div class="col-md-3"><div class="stat-card"><div class="muted small">Target career</div><div class="fw-bold mt-2"><?=h($careerName)?></div></div></div><div class="col-md-3"><div class="stat-card"><div class="muted small">Baseline assessment</div><div class="stat-number"><?=round($a['percentage'])?>%</div></div></div><div class="col-md-3"><div class="stat-card"><div class="muted small">Practice validation</div><div class="stat-number"><?=$p['percentage']?>%</div></div></div><div class="col-md-3"><div class="stat-card"><div class="muted small">Mastery check</div><div class="stat-number"><?=$m?round($m['percentage']).'%':'—'?></div></div></div></div>
<div class="mt-4 d-flex flex-wrap gap-2"><a href="dashboard.php" class="btn btn-primary">Return to improved dashboard <i class="bi bi-arrow-right"></i></a><button type="button" class="btn btn-outline-secondary" id="printPlanBtn"><i class="bi bi-printer"></i> Print career certificate</button></div></div>
<div class="certificate" id="certificate"><div class="certificate-inner"><div class="certificate-kicker">SKILLBRIDGE · CAREER READINESS CERTIFICATE</div><div class="certificate-name"><?=h($userName??'SkillBridge Learner')?></div><div class="certificate-career"><?=h($careerName)?></div><div class="certificate-readiness"><?=$readiness?>%</div><div class="certificate-meta">This certificate recognizes completion of the SkillBridge career-readiness journey, including baseline assessment, practical challenge validation and skill mastery evidence for the selected career path.</div><div class="certificate-skills"><strong>Validated focus:</strong> <?=h($skillNames)?></div><div class="certificate-sign">SKILLBRIDGE · CAREER LAUNCHPAD · <?=date('F Y')?></div></div></div>
<script>
(function(){
'use strict';

const summaryEl=document.getElementById('profileSummary');
const copyBtn=document.getElementById('copySummaryBtn');
const copyFeedback=document.getElementById('copyFeedback');

async function copyText(text){
  if(navigator.clipboard && window.isSecureContext){
    await navigator.clipboard.writeText(text);
    return;
  }
  const area=document.createElement('textarea');
  area.value=text;
  area.setAttribute('readonly','');
  area.style.position='fixed';
  area.style.left='-9999px';
  document.body.appendChild(area);
  area.select();
  const ok=document.execCommand('copy');
  document.body.removeChild(area);
  if(!ok) throw new Error('Copy failed');
}

if(copyBtn && summaryEl){
  copyBtn.addEventListener('click',async function(){
    try{
      await copyText(summaryEl.value);
      copyBtn.innerHTML='<i class="bi bi-check2"></i> Profile summary copied';
      if(copyFeedback) copyFeedback.textContent='Ready to paste into your resume, LinkedIn About section or portfolio.';
    }catch(e){
      if(copyFeedback) copyFeedback.textContent='Copy could not be completed automatically. Select the summary manually.';
    }
  });
}

/* ---------------- Portfolio + placement checklist ---------------- */
function restoreChecklist(selector){
  document.querySelectorAll(selector).forEach(function(box){
    const key=box.dataset.key;
    box.checked=localStorage.getItem(key)==='1';
    box.addEventListener('change',function(){
      localStorage.setItem(key,box.checked?'1':'0');
      if(selector==='.portfolio-check') updatePortfolio();
      if(selector==='.launch-check') updateLaunchProgress();
    });
  });
}

function updatePortfolio(){
  const boxes=Array.from(document.querySelectorAll('.portfolio-check'));
  const done=boxes.filter(function(x){return x.checked;}).length;
  const total=boxes.length;
  const pct=total ? Math.round(done*100/total) : 0;
  const percent=document.getElementById('portfolioPercent');
  const bar=document.getElementById('portfolioBar');
  const status=document.getElementById('portfolioStatus');
  if(percent) percent.textContent=pct+'%';
  if(bar) bar.style.width=pct+'%';
  if(status) status.textContent=pct===100?'Portfolio ready':pct===0?'Not started':pct+'% complete';
}

function updateLaunchProgress(){
  const boxes=Array.from(document.querySelectorAll('.launch-check'));
  const done=boxes.filter(function(x){return x.checked;}).length;
  const total=boxes.length;
  const pct=total ? Math.round(done*100/total) : 0;
  const label=document.getElementById('launchProgress');
  const bar=document.getElementById('launchProgressBar');
  if(label) label.textContent=pct+'% complete';
  if(bar) bar.style.width=pct+'%';
}

restoreChecklist('.portfolio-check');
restoreChecklist('.launch-check');
updatePortfolio();
updateLaunchProgress();

/* ---------------- Five-question interview simulator ---------------- */
const qa=<?=json_encode($qa, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;
const startBtn=document.getElementById('startInterviewBtn');
const sim=document.getElementById('simulator');
const result=document.getElementById('simResult');
const submitBtn=document.getElementById('submitSimBtn');
const skipBtn=document.getElementById('skipSimBtn');
const retryBtn=document.getElementById('retrySimBtn');
const answer=document.getElementById('simAnswer');
const question=document.getElementById('simQuestion');
const feedback=document.getElementById('simFeedback');
const step=document.getElementById('simStep');
const timerEl=document.getElementById('simTimer');
const progress=document.getElementById('simProgress');
const scoreEl=document.getElementById('simScore');
const resultText=document.getElementById('simResultText');

let simIndex=0;
let simTotal=0;
let timerId=null;
let timeLeft=60;
let submitted=false;

function stopTimer(){
  if(timerId!==null){
    clearInterval(timerId);
    timerId=null;
  }
}

function renderTimer(){
  const mins=Math.floor(timeLeft/60);
  const secs=timeLeft%60;
  if(timerEl) timerEl.textContent=String(mins).padStart(2,'0')+':'+String(secs).padStart(2,'0');
}

function loadQuestion(){
  stopTimer();
  if(!qa.length) return;
  const item=qa[simIndex];
  submitted=false;
  timeLeft=60;
  if(step) step.textContent='Question '+(simIndex+1)+' of '+qa.length;
  if(progress) progress.style.width=((simIndex+1)/qa.length*100)+'%';
  if(question) question.textContent=item.q;
  if(answer) answer.value='';
  if(feedback) feedback.innerHTML='<span class="muted">Think about the approach, tools, decisions and result.</span>';
  if(submitBtn) submitBtn.textContent='Submit answer';
  renderTimer();
  timerId=setInterval(function(){
    timeLeft--;
    renderTimer();
    if(timeLeft<=0){
      stopTimer();
      submitAnswer(true);
    }
  },1000);
}

function evaluateAnswer(){
  const text=(answer ? answer.value : '').trim().toLowerCase();
  const keys=qa[simIndex].keys || [];
  if(!text) return 0;
  let hits=0;
  keys.forEach(function(key){
    if(text.includes(String(key).toLowerCase())) hits++;
  });
  const words=text.split(/\s+/).filter(Boolean).length;
  const depth=Math.min(20,Math.floor(words/5));
  const keywordScore=keys.length ? (hits/keys.length)*80 : 0;
  return Math.max(0,Math.min(100,Math.round(keywordScore+depth)));
}

function submitAnswer(auto){
  if(submitted) return;
  submitted=true;
  stopTimer();
  const score=evaluateAnswer();
  simTotal+=score;
  const label=score>=75?'Strong answer':score>=50?'Good start':'Needs more detail';
  if(feedback){
    feedback.innerHTML='<strong>'+label+'</strong> · '+score+'% — '+(auto?'Time ended. ':'')+
      'Add concrete tools, explain your approach and mention the result or impact.';
  }
  if(submitBtn) submitBtn.textContent=simIndex===qa.length-1?'Finish interview':'Next question';
}

function nextOrFinish(){
  if(!submitted){
    submitAnswer(false);
    return;
  }
  if(simIndex<qa.length-1){
    simIndex++;
    loadQuestion();
  }else{
    stopTimer();
    if(sim) sim.classList.add('d-none');
    if(result) result.classList.remove('d-none');
    const final=qa.length ? Math.round(simTotal/qa.length) : 0;
    if(scoreEl) scoreEl.textContent=final+'%';
    if(resultText){
      resultText.textContent=final>=75
        ? 'Your answers covered several role-relevant concepts. Practice again to improve clarity and examples.'
        : 'Keep practicing. Add concrete tools, decisions, results and project examples to strengthen your answers.';
    }
  }
}

if(startBtn){
  startBtn.addEventListener('click',function(){
    startBtn.classList.add('d-none');
    if(result) result.classList.add('d-none');
    if(sim) sim.classList.remove('d-none');
    simIndex=0;
    simTotal=0;
    loadQuestion();
    setTimeout(function(){if(answer) answer.focus();},50);
  });
}

if(submitBtn){
  submitBtn.addEventListener('click',nextOrFinish);
}

if(skipBtn){
  skipBtn.addEventListener('click',function(){
    if(!submitted){
      submitted=true;
      stopTimer();
      if(feedback) feedback.innerHTML='<strong>Skipped</strong> — include your approach, tools and result in a stronger answer.';
    }
    nextOrFinish();
  });
}

if(retryBtn){
  retryBtn.addEventListener('click',function(){
    stopTimer();
    if(result) result.classList.add('d-none');
    if(startBtn) startBtn.classList.remove('d-none');
  });
}

/* ---------------- One-page career certificate ---------------- */
const printBtn=document.getElementById('printPlanBtn');

function escapeHtml(value){
  return String(value??'').replace(/[&<>"']/g,function(ch){
    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch];
  });
}

function printCertificate(){
  const popup=window.open('','_blank','width=1200,height=850');
  if(!popup){
    alert('Please allow pop-ups for SkillBridge to print the certificate.');
    return;
  }

  const name=<?=json_encode($userName??'SkillBridge Learner', JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;
  const career=<?=json_encode($careerName, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;
  const readiness=<?=json_encode($readiness)?>;
  const skills=<?=json_encode($skillNames, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;
  const month=<?=json_encode(date('F Y'))?>;

  popup.document.open();
  popup.document.write('<!doctype html><html><head><meta charset="utf-8"><title>SkillBridge Career Readiness Certificate</title>'+
  '<style>'+
  '@page{size:A4 landscape;margin:0}'+
  'html,body{margin:0;width:297mm;height:210mm;background:#fff}'+
  'body{font-family:Arial,Helvetica,sans-serif;color:#1f2937}'+
  '.page{width:297mm;height:210mm;box-sizing:border-box;padding:8mm;display:flex;align-items:center;justify-content:center}'+
  '.certificate{width:100%;height:100%;box-sizing:border-box;border:8px double #6d28d9;padding:14mm;position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}'+
  '.certificate:before{content:"";position:absolute;inset:5mm;border:1px solid #c4b5fd}'+
  '.kicker{font-size:12px;font-weight:800;letter-spacing:4px;color:#6d28d9;position:relative}'+
  '.name{font-size:34px;font-weight:900;margin:12px 0 4px;position:relative}'+
  '.career{font-size:27px;font-weight:800;color:#4c1d95;position:relative}'+
  '.score{font-size:56px;font-weight:900;color:#6d28d9;margin:12px 0;position:relative}'+
  '.text{font-size:14px;line-height:1.7;max-width:760px;position:relative}'+
  '.skills{font-size:13px;margin-top:16px;position:relative}'+
  '.sign{font-size:11px;letter-spacing:1.5px;margin-top:30px;position:relative}'+
  '</style></head><body><div class="page"><div class="certificate">'+
  '<div class="kicker">SKILLBRIDGE · CAREER READINESS CERTIFICATE</div>'+
  '<div class="name">'+escapeHtml(name)+'</div>'+
  '<div class="career">'+escapeHtml(career)+'</div>'+
  '<div class="score">'+escapeHtml(readiness)+'%</div>'+
  '<div class="text">This certificate recognizes completion of the SkillBridge career-readiness journey, including baseline assessment, practical challenge validation and skill mastery evidence for the selected career path.</div>'+
  '<div class="skills"><strong>Validated focus:</strong> '+escapeHtml(skills)+'</div>'+
  '<div class="sign">SKILLBRIDGE · CAREER LAUNCHPAD · '+escapeHtml(month)+'</div>'+
  '</div></div></body></html>');
  popup.document.close();
  popup.focus();
  setTimeout(function(){popup.print();},350);
}

if(printBtn) printBtn.addEventListener('click',printCertificate);

})();
</script>
<?php require 'footer.php';?>
