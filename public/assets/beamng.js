'use strict';
(() => {
  const steps=['Queued','Road network','Elevation','Aerial imagery','Geographic context','Terrain analysis','Road shaping','Water','Structures and median','Terrain materials','Roads, traffic and events','Scenery','Packaging'];
  function stageFor(job){
    if(job.status==='complete')return steps.length;
    if(Number.isInteger(job.stage)&&job.stage>=0&&job.stage<=steps.length)return job.stage;
    const message=job.progress||'';
    const stages=[
      [/Finalizing.*ZIP/i,12],[/Placing regional scenery/i,11],[/Building road surfaces/i,10],
      [/Writing collision|Blending bounded aerial|Writing terrain materials/i,9],
      [/Building bridges|Updating tunnel seams|Building exact pavement-edge median/i,8],
      [/Preparing mapped water surfaces/i,7],[/Shaping the road|Checking and removing terrain|Applying accepted banking/i,6],
      [/Validating elevation|Classifying grass|aerial shadows/i,5],
      [/Banking evidence|LiDAR|Preparing geographic context|Preparing terrain|Fetching mapped water|water boundaries|building|guardrail|intersecting road/i,4],
      [/NAIP|aerial|Aligning aerial/i,3],[/USGS elevation|Aligning dem/i,2],[/Matching.*(carriageway|road network)/i,1]
    ];
    return stages.find(([pattern])=>pattern.test(message))?.[1]??null;
  }

  let timer,view=0;
  window.sweeplineBeamStop=()=>{++view;clearTimeout(timer);};
  window.sweeplineBeamExport=(container,road,context={})=>{
    const current=++view;clearTimeout(timer);
    const node=(tag,text)=>{const n=document.createElement(tag);if(text)n.textContent=text;return n;};
    const action=node('a','Generate BeamNG');action.href='#';action.className='beam-action';
    const section=node('div');section.className='beam-status';section.hidden=true;
    const status=node('span');status.setAttribute('role','status');status.setAttribute('aria-live','polite');
    const spinner=node('span');spinner.className='spinner';spinner.hidden=true;spinner.setAttribute('aria-hidden','true');
    const cancel=node('button','Cancel export');cancel.type='button';cancel.hidden=true;
    const progress=node('div');progress.className='beam-steps';progress.hidden=true;
    const stepLabel=node('div');stepLabel.className='beam-step-label';
    const track=node('div');track.className='beam-step-track';track.setAttribute('role','img');
    const segments=steps.map(label=>{const segment=node('span');segment.title=label;segment.setAttribute('aria-hidden','true');track.append(segment);return segment;});
    progress.append(stepLabel,track);
    const notices=node('details');notices.className='beam-notices';notices.hidden=true;
    const noticeTitle=node('summary','Export notices'),noticeBody=node('p');notices.append(noticeTitle,noticeBody);
    const diagnostic=node('a','Download diagnostic ZIP');diagnostic.hidden=true;diagnostic.className='beam-diagnostic';diagnostic.setAttribute('download','');
    const banking=node('details');banking.className='beam-notices';banking.hidden=true;
    const bankingTitle=node('summary','Banking details'),bankingBody=node('p');banking.append(bankingTitle,bankingBody);
    section.append(spinner,status,cancel,progress,notices,diagnostic,banking);container.append(action,section);
    const user=window.SweepLineAccount?.user?.id;
    const baseStorageKey='sweepline:beamng:'+user+':'+(road.geometry_key||road.id)+':'+(context.orientation||'forward')+':'+(context.preferredName||road.name||'');
    const storageKey=baseStorageKey+':stock',noticeKey=storageKey+':notice';
    let jobId=null,busy=false,ready=false,expires=0,lastStage=0;
    const paint=job=>{
      if(!['queued','running'].includes(job.status)){try{window.sessionStorage?.removeItem(storageKey);}catch(_){}}
      busy=['queued','running'].includes(job.status);
      ready=job.status==='complete'&&!!job.download_url;
      expires=job.expires_at?Date.parse(job.expires_at):0;
      action.textContent=ready?'Download BeamNG':busy?'Generating BeamNG…':'Generate BeamNG';
      action.classList.toggle('beam-ready',ready);action.setAttribute('aria-disabled',String(busy));
      action.href=ready?job.download_url:'#';
      if(ready)action.setAttribute('download','');else action.removeAttribute('download');
      const failed=job.status==='failed',cancelled=job.status==='cancelled',stopped=failed||cancelled;
      section.hidden=false;section.classList.toggle('beam-error',failed);
      const diagnosticUrl=failed&&/^\/api\/beamng\/[a-f0-9]{32}\/diagnostics$/.test(job.diagnostic_url||'')?job.diagnostic_url:null;
      diagnostic.hidden=!diagnosticUrl;if(diagnosticUrl)diagnostic.href=diagnosticUrl;else diagnostic.removeAttribute('href');
      cancel.hidden=!busy;spinner.hidden=!busy;
      progress.hidden=!busy&&!ready&&!stopped;
      const stage=Number.isInteger(job.stage)?stageFor(job):Math.max(lastStage,stageFor(job)??lastStage),complete=stage===steps.length;lastStage=stage;
      if(busy&&jobId){try{window.sessionStorage?.setItem(storageKey,JSON.stringify({id:jobId,stage:lastStage}));}catch(_){}}
      stepLabel.textContent=complete?'All export steps complete':`${stopped?(cancelled?'Cancelled at step ':'Stopped at step '):'Step '}${stage+1} of ${steps.length} · ${steps[stage]}`;
      track.setAttribute('aria-label',stepLabel.textContent+'. Steps indicate stages, not elapsed time or percentage.');
      segments.forEach((segment,index)=>{segment.classList.toggle('is-complete',complete||index<stage);segment.classList.toggle('is-current',!complete&&!stopped&&index===stage);segment.classList.toggle('is-stopped',stopped&&index===stage);});

      status.setAttribute('role',failed?'alert':'status');status.setAttribute('aria-live',failed?'assertive':'polite');
      status.textContent=failed?'BeamNG export could not be generated. '+(job.error||job.progress||'No reason was returned. Please retry; if it persists, ask a SuperAdmin to check Manage.'):(cancelled?'Export cancelled. Last activity: '+(job.progress||steps[stage]):(job.progress||''));
      if(busy&&Number.isInteger(job.queue_position)&&Number.isInteger(job.queue_total))status.textContent=(job.status==='queued'?'In queue ':'Processing ')+job.queue_position+' of '+job.queue_total+(job.status==='running'&&job.progress?' · '+job.progress:'');
      if(failed&&job.progress)status.textContent+=' Last activity: '+job.progress;
      if(ready&&job.banking_summary)status.textContent+=' '+job.banking_summary;
      const bankingDetails=Array.isArray(job.banking_details)?job.banking_details.filter(d=>d&&typeof d.label==='string'&&typeof d.message==='string'):[];
      banking.hidden=!ready||!bankingDetails.length;bankingTitle.textContent='Banking details ('+bankingDetails.length+')';
      bankingBody.textContent=bankingDetails.map(d=>d.label+': '+d.message).join('\n\n');
      if(busy&&job.cancel_requested)status.textContent='Cancellation requested. Last activity: '+(job.progress||steps[stage]);
      const warnings=typeof job.warning==='string'?[...new Set(job.warning.trim().split(/(?<=[.!?])\s+/).filter(Boolean))]:[];
      notices.hidden=failed||warnings.length===0;noticeTitle.textContent='Export notices ('+warnings.length+')';noticeBody.textContent=warnings.join('\n');
      if(!failed&&warnings.length)status.textContent+=' Some map details are limited; expand Export notices for details.';
      // Keep actionable warnings; omit repetitive data-provenance reassurances, including saved jobs.
      status.textContent=status.textContent.replace(/(;\s*|\s+)(?:no (?:feature locations|sign locations|sign positions|replacement water) (?:were|was) invented|missing locations were not invented|no (?:fabricated imagery|synthetic terrain|guessed buildings|inferred roadside barriers) (?:were|was) substituted)\./gi,(_,separator)=>separator.trim()===';'?'.':'').trim();
      if(stopped){try{window.sessionStorage?.setItem(noticeKey,JSON.stringify({status:job.status,error:job.error,progress:job.progress,stage:lastStage,diagnostic_url:job.diagnostic_url}));}catch(_){}section.scrollIntoView?.({block:'nearest',behavior:'smooth'});}
      else if(busy||ready){try{window.sessionStorage?.removeItem(noticeKey);}catch(_){}}
      if(ready&&expires)timer=setTimeout(poll,Math.max(1000,expires-Date.now()+100));
      return busy;
    };
    const fail=e=>{busy=false;ready=false;paint({status:'failed',error:e?.message||'The export request failed. Check your connection and try again.'});};
    const poll=async(resuming=false)=>{
      if(current!==view||!jobId)return;
      try{const job=await window.sweeplineRequest('/api/beamng/'+jobId);if(current!==view)return;if(resuming&&!['queued','running','failed','cancelled'].includes(job.status)){try{window.sessionStorage?.removeItem(storageKey);}catch(_){}return;}if(paint(job))timer=setTimeout(poll,3000);}
      catch(e){if(current===view)fail(e);}
    };
    action.onclick=async event=>{
      if(ready&&(!expires||Date.now()<expires))return;
      event.preventDefault();if(busy)return;lastStage=0;clearTimeout(timer);paint({status:'queued',progress:'Queueing map generation…'});
      try{
        const payload={terrain_style:'stock',padding_miles:0.5,resolution:2048,orientation:context.orientation||'forward',...(context.preferredName?{preferred_name:context.preferredName}:{})};
        if(context.customId)payload.custom_id=context.customId;
        else if(context.favoriteId)payload.favorite_id=context.favoriteId;
        else Object.assign(payload,{road_id:road.id,profile:context.profile||'twisty',...((road.member_ids||[]).length>1?{member_ids:road.member_ids}:{})});
        const job=await window.sweeplineRequest('/api/beamng',{method:'POST',body:JSON.stringify(payload)});
        if(current!==view)return;jobId=job.id;
        try{window.sessionStorage?.setItem(storageKey,JSON.stringify({id:jobId}));}catch(_){}
        if(paint(job))timer=setTimeout(poll,3000);
      }catch(e){if(current===view)fail(e);}
    };
    cancel.onclick=async()=>{
      cancel.disabled=true;
      try{await window.sweeplineRequest('/api/beamng/'+jobId+'/cancel',{method:'POST',body:'{}'});await poll();}
      catch(e){if(current===view)status.textContent=e.message;}finally{cancel.disabled=false;}
    };
    try{const notice=window.sessionStorage?.getItem(noticeKey);if(notice){let saved;try{saved=JSON.parse(notice);}catch(_){saved={status:'failed',error:notice};}paint(saved&&typeof saved==='object'?saved:{status:'failed',error:notice});}}catch(_){}
    try{const saved=JSON.parse(window.sessionStorage?.getItem(storageKey)||'null');if(saved&&/^[a-f0-9]{32}$/.test(saved.id)){jobId=saved.id;lastStage=Number.isInteger(saved.stage)&&saved.stage>=0&&saved.stage<steps.length?saved.stage:0;poll(true);}}catch(_){}
  };
})();
