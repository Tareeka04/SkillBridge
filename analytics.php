<?php
require_once 'auth.php'; require_login();
$uid=current_user_id(); $career=get_career($conn,$uid); if(!$career){header('Location: career.php');exit;}
$careerId=(int)$career['id'];
$a=latest_assessment($conn,$uid,$careerId); $m=latest_mastery($conn,$uid,$careerId); $p=practice_stats($conn,$uid,$careerId);
$assessment=(float)($a['percentage']??0); $mastery=(float)($m['percentage']??0); $practice=(float)($p['percentage']??0);
$challengeScore=0; $csq=$conn->prepare('SELECT AVG(best_score) score FROM (SELECT challenge_id,MAX(score) best_score FROM challenge_submissions WHERE user_id=? GROUP BY challenge_id) x'); if($csq){$csq->bind_param('i',$uid);$csq->execute();$challengeScore=(float)($csq->get_result()->fetch_assoc()['score']??0);}

$skills=[]; $st=$conn->prepare('SELECT id,skill_name,required_percentage FROM career_skills WHERE career_id=? ORDER BY skill_order,id'); $st->bind_param('i',$careerId);$st->execute();$skills=$st->get_result()->fetch_all(MYSQLI_ASSOC);
$masteryScores = (is_array($m['_skill_scores'] ?? null) && !empty($m['_skill_scores'])) ? $m['_skill_scores'] : [];
$assessmentScores = (is_array($a['_skill_scores'] ?? null) && !empty($a['_skill_scores'])) ? $a['_skill_scores'] : [];
$current = $masteryScores ?: $assessmentScores;
$skillNames=[];$skillScores=[];$skillTargets=[];$gaps=[];
foreach($skills as $s){$n=$s['skill_name'];$v=$current[$n]??0;if(is_array($v))$v=$v['percentage']??0;$v=(float)$v;$skillNames[]=$n;$skillScores[]=round($v);$skillTargets[]=(int)$s['required_percentage'];$gaps[$n]=round($v-(int)$s['required_percentage']);}
$readiness=round(($assessment*.35)+($practice*.20)+($mastery*.25)+($challengeScore*.10)+(step_index($career['current_flow_step']??'assessment')/8*10));$readiness=min(100,max(0,$readiness));
$weakest='—';$largestGap=0;foreach($gaps as $n=>$g){if($g<$largestGap){$largestGap=$g;$weakest=$n;}}
if($weakest==='—' && $skillNames){$min=array_keys($skillScores,min($skillScores));$weakest=$skillNames[$min[0]];}
$mean=$skillScores?round(array_sum($skillScores)/count($skillScores),1):0;
$variance=0;if(count($skillScores)>1){foreach($skillScores as $v)$variance+=pow($v-$mean,2);$variance/=(count($skillScores)-1);} $std=round(sqrt($variance),1);
$sorted=$skillScores;$median=0;if($sorted){sort($sorted);$c=count($sorted);$median=$c%2?$sorted[intdiv($c,2)]:round(($sorted[$c/2-1]+$sorted[$c/2])/2,1);}
$trend=[];$q=$conn->prepare('SELECT percentage,attempted_at FROM assessment_attempts WHERE user_id=? AND career_id=? ORDER BY id ASC LIMIT 8');$q->bind_param('ii',$uid,$careerId);$q->execute();$trend=$q->get_result()->fetch_all(MYSQLI_ASSOC);
$latestModel=null;$modelFile=__DIR__.'/analytics/results/analytics_results_'.$uid.'.json';$modelInput=json_encode(['assessment'=>$assessment,'practice'=>$practice,'mastery'=>$mastery,'challenge'=>$challengeScore,'generated_at'=>date('c')]);
$pythonCandidates=[];
$conda=getenv('CONDA_PREFIX');if($conda)$pythonCandidates[]=$conda.DIRECTORY_SEPARATOR.'python.exe';
$winUser=getenv('USERNAME')?:getenv('USER')?:get_current_user(); $pythonCandidates=array_merge($pythonCandidates,[getenv('LOCALAPPDATA').'/Programs/Python/Python312/python.exe',getenv('LOCALAPPDATA').'/Programs/Python/Python311/python.exe','C:/ProgramData/anaconda3/python.exe','C:/Users/'.$winUser.'/anaconda3/python.exe','C:/Users/'.$winUser.'/miniconda3/python.exe']);
$foundPython=null;foreach($pythonCandidates as $py){if($py&&is_file($py)){$foundPython=$py;break;}}
if(!$foundPython){$where=@shell_exec('where python 2>NUL');if($where){foreach(preg_split('/\r?\n/',trim($where)) as $candidate){$candidate=trim($candidate);if($candidate&&stripos($candidate,'WindowsApps')===false&&is_file($candidate)){$foundPython=$candidate;break;}}}}
if(!$foundPython){$where=@shell_exec('where conda 2>NUL');if($where){$condaExe=trim(strtok($where,"\r\n"));if($condaExe){$root=dirname(dirname($condaExe));$foundPython=$root.'/python.exe';}}}
if(!$foundPython){$where=@shell_exec('where jupyter 2>NUL');if($where){$j=trim(strtok($where,"\r\n"));if($j){$root=dirname(dirname($j));$foundPython=$root.'/python.exe';}}}
$engine=__DIR__.'/analytics/ml_engine.py';
if($foundPython&&is_file($engine)){
 $cmd='"'.str_replace('"','\"',$foundPython).'" "'.str_replace('"','\"',$engine).'"';
 $descriptors=[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']];$proc=@proc_open($cmd,$descriptors,$pipes,__DIR__);
 if(is_resource($proc)){fwrite($pipes[0],$modelInput);fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($proc);$parsed=json_decode(trim($out),true);if(is_array($parsed)&&empty($parsed['error'])){$latestModel=$parsed;@file_put_contents($modelFile,json_encode($parsed,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),LOCK_EX);}}
}
if(!$latestModel){if(is_file($modelFile)){$raw=@file_get_contents($modelFile);$latestModel=json_decode($raw,true);}}
$insights=[];
if($weakest!=='—')$insights[]="<strong>Priority skill:</strong> {$weakest} needs the most attention against the career target.";
if($practice>$assessment+5)$insights[]='<strong>Practice uplift:</strong> your practical performance is above the baseline assessment.';
if($mastery>$practice+5)$insights[]='<strong>Mastery signal:</strong> your mastery result is currently ahead of practice validation.';
if($readiness>=85)$insights[]='<strong>Readiness:</strong> your validated evidence is in a strong completion range; focus on interview and portfolio proof.';else $insights[]='<strong>Next move:</strong> strengthen the largest skill gap and repeat a practical challenge.';
$page_title='Data Science & Analytics'; require 'header.php';
?>
<div class="analytics-hero mb-4"><div><span class="analytics-kicker"><i class="bi bi-stars"></i> DATA SCIENCE ENGINE</span><h1>Career Analytics</h1><p>Turn your SkillBridge activity into measurable insights, learning priorities and machine-learning signals.</p></div><div class="analytics-hero-badge"><span>Current readiness</span><strong><?=$readiness?>%</strong><small><?=h($career['career_name'])?></small></div></div>
<div class="row g-3 mb-4">
<div class="col-md-3"><div class="analytics-stat"><span>Mean skill score</span><strong><?=$mean?>%</strong><small>Across <?=$skillNames?count($skillNames):0?> tracked skills</small></div></div>
<div class="col-md-3"><div class="analytics-stat"><span>Median skill score</span><strong><?=$median?>%</strong><small>Central performance value</small></div></div>
<div class="col-md-3"><div class="analytics-stat"><span>Standard deviation</span><strong><?=$std?></strong><small>Skill-score spread</small></div></div>
<div class="col-md-3"><div class="analytics-stat"><span>Priority skill</span><strong class="priority-text"><?=h($weakest)?></strong><small>Largest current gap</small></div></div>
</div>
<div class="row g-4">
<div class="col-lg-7"><div class="cardx analytics-card"><div class="section-head"><div><span class="eyebrow">Performance</span><h3>Skill profile</h3><p class="muted">Current skill evidence compared with the selected career target. Each bar represents a different career skill.</p></div><span class="ai-pill"><i class="bi bi-bar-chart-fill"></i> Live data</span></div><div class="chart-wrap"><canvas id="skillChart"></canvas></div></div></div>
<div class="col-lg-5"><div class="cardx analytics-card"><div class="section-head"><div><span class="eyebrow">Multivariate view</span><h3>Learning evidence radar</h3><p class="muted">A holistic view of assessment, practice, mastery, challenge and journey progress.</p></div></div><div class="chart-wrap radar-wrap"><canvas id="radarChart"></canvas></div></div></div>
<div class="col-lg-6"><div class="cardx analytics-card"><div class="section-head"><div><span class="eyebrow">Progress over time</span><h3>Assessment trend</h3><p class="muted mb-0">Every submitted assessment attempt is plotted in chronological order.</p></div></div><?php if($trend): $tw=720;$th=300;$padL=55;$padR=22;$padT=24;$padB=48;$innerW=$tw-$padL-$padR;$innerH=$th-$padT-$padB;$pts=[];$n=count($trend);foreach($trend as $i=>$tr){$x=$n===1?$padL+$innerW/2:$padL+($i/($n-1))*$innerW;$v=max(0,min(100,(float)$tr['percentage']));$y=$padT+(100-$v)/100*$innerH;$pts[]=round($x,1).','.round($y,1);} ?><div class="svg-trend-wrap"><svg viewBox="0 0 <?=$tw?> <?=$th?>" role="img" aria-label="Assessment score trend"><line x1="<?=$padL?>" y1="<?=$padT?>" x2="<?=$padL?>" y2="<?=$th-$padB?>" stroke="#d0d5dd"/><line x1="<?=$padL?>" y1="<?=$th-$padB?>" x2="<?=$tw-$padR?>" y2="<?=$th-$padB?>" stroke="#d0d5dd"/><?php foreach([0,20,40,60,80,100] as $tick):$yy=$padT+(100-$tick)/100*$innerH;?><line x1="<?=$padL?>" y1="<?=$yy?>" x2="<?=$tw-$padR?>" y2="<?=$yy?>" stroke="#eef0f4"/><text x="<?=$padL-10?>" y="<?=$yy+4?>" text-anchor="end" font-size="12" fill="#667085"><?=$tick?></text><?php endforeach;?><polyline fill="none" stroke="#6d4aff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" points="<?=implode(' ',$pts)?>"/><?php foreach($trend as $i=>$tr):$v=max(0,min(100,(float)$tr['percentage']));$x=$n===1?$padL+$innerW/2:$padL+($i/($n-1))*$innerW;$y=$padT+(100-$v)/100*$innerH;$label=date('d M',strtotime($tr['attempted_at']));?><circle cx="<?=round($x,1)?>" cy="<?=round($y,1)?>" r="6" fill="#6d4aff" stroke="#fff" stroke-width="2"><title><?=$label?> — <?=round($v)?>%</title></circle><text x="<?=round($x,1)?>" y="<?=$th-18?>" text-anchor="middle" font-size="11" fill="#667085"><?=h($label)?></text><?php endforeach;?><text x="18" y="<?=$padT+5?>" font-size="12" fill="#667085">%</text></svg></div><div class="small muted mt-2">Latest: <strong><?=round((float)$trend[count($trend)-1]['percentage'])?>%</strong> · <?=count($trend)?> attempt<?=count($trend)===1?'':'s'?></div><?php else:?><div class="chart-empty-state"><div class="chart-empty-icon"><i class="bi bi-graph-up"></i></div><strong>No assessment trend yet</strong><span>Complete and submit an assessment. Each future attempt will appear here automatically.</span></div><?php endif;?></div></div>
<div class="col-lg-6"><div class="cardx analytics-card"><div class="section-head"><div><span class="eyebrow">Readiness signals</span><h3>Evidence mix</h3></div></div><div class="evidence-grid"><div><span>Assessment</span><strong><?=$assessment?>%</strong></div><div><span>Practice</span><strong><?=$practice?>%</strong></div><div><span>Mastery</span><strong><?=$mastery?>%</strong></div><div><span>Journey</span><strong><?=step_index($career['current_flow_step']??'assessment')?>/8</strong></div></div><div class="mt-4"><div class="d-flex justify-content-between small mb-2"><span>Career readiness</span><strong><?=$readiness?>%</strong></div><div class="analytics-progress"><span style="width:<?=$readiness?>%"></span></div></div></div></div>
</div>
<div class="row g-4 mt-1">
<div class="col-lg-7"><div class="cardx"><div class="section-head"><div><span class="eyebrow">Automated interpretation</span><h3>Data-driven insights</h3></div><span class="ai-pill"><i class="bi bi-lightbulb"></i> Explainable</span></div><div class="insight-list"><?php foreach($insights as $i=>$text):?><div class="insight-item"><span><?=($i+1)?></span><p><?=$text?></p></div><?php endforeach;?></div></div></div>
<div class="col-lg-5"><div class="cardx recommendation-card"><span class="eyebrow">Recommendation engine</span><h3>What to work on next</h3><div class="recommend-focus"><div class="recommend-icon"><i class="bi bi-bullseye"></i></div><div><small>Priority skill</small><strong><?=h($weakest)?></strong></div></div><p class="muted">Use the skill-gap page and practice challenges to close the largest evidence gap, then rerun your mastery check.</p><a class="btn btn-primary w-100" href="skill_gap.php">Open personalized skill gap <i class="bi bi-arrow-right"></i></a></div></div>
</div>
<div class="cardx mt-4"><div class="section-head"><div><span class="eyebrow">Machine learning</span><h3>Learning profile</h3><p class="muted">Automatically generated by the Python + scikit-learn ML engine from your latest SkillBridge performance data. No Jupyter action is required for normal use.</p></div><span class="ml-badge"><i class="bi bi-cpu"></i> Python + scikit-learn</span></div><div class="row g-3"><div class="col-md-4"><div class="ml-box"><small>K-Means profile</small><strong><?=h($latestModel['cluster_label']??'Updating automatically')?></strong><span>Groups learners by assessment, practice, mastery and challenge performance.</span></div></div><div class="col-md-4"><div class="ml-box"><small>Readiness prediction</small><strong><?=isset($latestModel['predicted_readiness'])?round($latestModel['predicted_readiness']).'%':'—'?></strong><span>Probability of meeting the trained readiness threshold.</span></div></div><div class="col-md-4"><div class="ml-box"><small>Demo model accuracy</small><strong><?=isset($latestModel['model_accuracy'])?round($latestModel['model_accuracy']).'%':'—'?></strong><span><?= $latestModel?'Accuracy on generated demonstration data; it is not real-world validation.':'ML will refresh automatically when Python/scikit-learn is available.' ?></span></div></div></div><?php if($latestModel): ?><div class="analytics-ml-result"><div class="d-flex justify-content-between flex-wrap gap-2"><div><div class="ml-result-title">What the model says</div><div class="ml-result-meta"><?=h($latestModel['career_name']??$career['career_name'])?> · Current readiness <?=round((float)($latestModel['current_readiness']??$readiness))?>%</div></div><span class="status status-good">Model result available</span></div><?php if(!empty($latestModel['recommendations'])): ?><div class="mt-3"><?php foreach(array_slice($latestModel['recommendations'],0,3) as $rec): ?><div class="ml-recommendation"><i class="bi bi-arrow-right-circle-fill"></i><span><?=h($rec)?></span></div><?php endforeach; ?></div><?php endif; ?><div class="small muted mt-3">Generated automatically by the SkillBridge Python ML engine using synthetic demonstration peers. This result demonstrates the workflow and is not a validated real-world prediction. Jupyter is included for development and academic demonstration.</div></div><?php else: ?><div class="analytics-ml-result"><strong>Automatic ML is ready.</strong><div class="muted mt-1">The dashboard could not locate a working Anaconda/Python interpreter on this computer yet. The rest of SkillBridge remains fully usable. Once Python is available, this profile is generated automatically when Analytics opens.</div></div><?php endif; ?></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(() => {
  const labels = <?=json_encode($skillNames, JSON_UNESCAPED_UNICODE)?>;
  const scores = <?=json_encode($skillScores, JSON_NUMERIC_CHECK)?>;
  const targets = <?=json_encode($skillTargets, JSON_NUMERIC_CHECK)?>;
  const trendLabels = <?=json_encode(array_map(fn($x)=>date('d M',strtotime($x['attempted_at'])),$trend), JSON_UNESCAPED_UNICODE)?>;
  const trendValues = <?=json_encode(array_map(fn($x)=>(float)$x['percentage'],$trend), JSON_NUMERIC_CHECK)?>;
  const radarLabels = ['Assessment','Practice','Mastery','Challenge','Journey','Readiness'];
  const radarValues = [<?=$assessment?>,<?=$practice?>,<?=$mastery?>,<?=$challengeScore?>,<?=round(step_index($career['current_flow_step']??'assessment')/8*100)?>,<?=$readiness?>];
  const radarTargets = [70,70,70,70,100,85];

  // High-DPI rendering prevents fuzzy/blurry canvas text and lines on Windows displays.
  Chart.defaults.devicePixelRatio = Math.max(2, Math.min(3, window.devicePixelRatio || 1));
  Chart.defaults.font.family = 'Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
  Chart.defaults.font.size = 13;
  Chart.defaults.color = '#475467';

  const gridColor = 'rgba(71,84,103,.14)';
  const axisColor = '#667085';
  const currentColor = '#6d4aff';
  const currentFill = 'rgba(109,74,255,.18)';
  const targetColor = '#e85d75';
  const targetFill = 'rgba(232,93,117,.12)';

  function prepareCanvas(id) {
    const canvas = document.getElementById(id);
    if (!canvas) return null;
    const parent = canvas.parentElement;
    const rect = parent.getBoundingClientRect();
    // Let Chart.js own the bitmap size. CSS only controls the visual size.
    canvas.style.width = '100%';
    canvas.style.height = '100%';
    canvas.width = Math.max(1, Math.floor(rect.width * Chart.defaults.devicePixelRatio));
    canvas.height = Math.max(1, Math.floor(rect.height * Chart.defaults.devicePixelRatio));
    return canvas;
  }

  const common = {
    responsive: true,
    maintainAspectRatio: false,
    devicePixelRatio: Chart.defaults.devicePixelRatio,
    animation: false,
    resizeDelay: 80,
    layout: { padding: { top: 8, right: 14, bottom: 4, left: 8 } }
  };

  const skillCanvas = prepareCanvas('skillChart');
  if (skillCanvas) {
    new Chart(skillCanvas, {
      type: 'bar',
      data: {
        labels,
        datasets: [
          { label: 'Current score', data: scores, backgroundColor: currentColor, borderColor: currentColor, borderWidth: 1, borderRadius: 8, maxBarThickness: 44 },
          { label: 'Career target', data: targets, backgroundColor: targetColor, borderColor: targetColor, borderWidth: 1, borderRadius: 8, maxBarThickness: 44 }
        ]
      },
      options: {
        ...common,
        indexAxis: 'y',
        scales: {
          x: { beginAtZero: true, max: 100, ticks: { stepSize: 20, precision: 0, font: { size: 12 } }, grid: { color: gridColor }, border: { color: gridColor } },
          y: { ticks: { font: { size: 12, weight: '600' }, autoSkip: false }, grid: { display: false }, border: { color: gridColor } }
        },
        plugins: {
          legend: { position: 'bottom', labels: { boxWidth: 14, boxHeight: 14, padding: 18, font: { size: 12, weight: '600' } } },
          tooltip: { displayColors: true, titleFont: { size: 13, weight: '700' }, bodyFont: { size: 13 }, padding: 10 }
        }
      }
    });
  }

  const radarCanvas = prepareCanvas('radarChart');
  if (radarCanvas) {
    new Chart(radarCanvas, {
      type: 'radar',
      data: {
        labels: radarLabels,
        datasets: [
          { label: 'Learning evidence', data: radarValues, borderColor: currentColor, backgroundColor: currentFill, pointBackgroundColor: currentColor, pointBorderColor: '#fff', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6, borderWidth: 3 },
          { label: 'Readiness benchmark', data: radarTargets, borderColor: targetColor, backgroundColor: targetFill, pointBackgroundColor: targetColor, pointBorderColor: '#fff', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6, borderWidth: 3 }
        ]
      },
      options: {
        ...common,
        scales: {
          r: {
            beginAtZero: true, max: 100, min: 0,
            ticks: { stepSize: 20, backdropColor: 'transparent', color: axisColor, font: { size: 11 } },
            grid: { color: gridColor, lineWidth: 1.2 },
            angleLines: { color: gridColor, lineWidth: 1.2 },
            pointLabels: { color: '#344054', font: { size: 12, weight: '600' }, padding: 8 }
          }
        },
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 14, boxHeight: 14, padding: 18, font: { size: 12, weight: '600' } } } }
      }
    });
  }

})();
</script>
<?php require 'footer.php'; ?>
