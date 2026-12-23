document.addEventListener('DOMContentLoaded',()=>{
 const menu=document.getElementById('menuBtn'), side=document.getElementById('sidebar');
 if(menu&&side) menu.addEventListener('click',()=>side.classList.toggle('open'));
 const form=document.getElementById('chatForm'), input=document.getElementById('chatInput'), messages=document.getElementById('chatMessages');
 function appendFormattedText(parent,text){
   const pattern=/\*\*(.+?)\*\*|`([^`]+)`/g;
   let start=0,match;
   while((match=pattern.exec(text))!==null){
     if(match.index>start)parent.appendChild(document.createTextNode(text.slice(start,match.index)));
     const node=document.createElement(match[1]?'strong':'code');
     node.textContent=match[1]||match[2];
     parent.appendChild(node);
     start=pattern.lastIndex;
   }
   if(start<text.length)parent.appendChild(document.createTextNode(text.slice(start)));
 }
 function formatAssistantBubble(element,text){
   element.replaceChildren();
   let list=null,listType='',paragraph=null;
   text.split(/\r?\n/).forEach(line=>{
     if(!line.trim()){list=null;listType='';paragraph=null;return;}
     const heading=line.match(/^#{1,3}\s+(.+)$/);
     if(heading){
       list=null;listType='';paragraph=null;
       const node=document.createElement('h4');appendFormattedText(node,heading[1]);element.appendChild(node);return;
     }
     const bullet=line.match(/^\s*[-*•]\s+(.+)$/);
     const numbered=line.match(/^\s*\d+[.)]\s+(.+)$/);
     if(bullet||numbered){
       paragraph=null;
       const nextType=bullet?'ul':'ol';
       if(!list||listType!==nextType){list=document.createElement(nextType);element.appendChild(list);listType=nextType;}
       const item=document.createElement('li');appendFormattedText(item,(bullet||numbered)[1]);list.appendChild(item);return;
     }
     list=null;listType='';
     if(!paragraph){paragraph=document.createElement('p');element.appendChild(paragraph);}
     else paragraph.appendChild(document.createTextNode(' '));
     appendFormattedText(paragraph,line.trim());
   });
 }
 function addBubble(text,kind){
   const el=document.createElement('div');el.className='chat-bubble '+kind;
   if(kind==='bot')formatAssistantBubble(el,text);else el.textContent=text;
   messages.appendChild(el);messages.scrollTop=messages.scrollHeight;
 }
 if(messages){
   messages.querySelectorAll('.chat-bubble.bot').forEach(el=>formatAssistantBubble(el,el.textContent));
   messages.scrollTop=messages.scrollHeight;
 }
 if(form) form.addEventListener('submit',async e=>{
   e.preventDefault();
   const q=input.value.trim(); if(!q)return;
   addBubble(q,'user'); input.value=''; input.disabled=true;
   const send=document.getElementById('chatSend'); if(send) send.disabled=true;
   addBubble('Thinking...','bot');
   try{
     const response=await fetch('api/ai-chat.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({message:q})});
     const data=await response.json();
     messages.lastElementChild.remove();
     if(!response.ok) throw new Error([data.error,data.details].filter(Boolean).join(' ' )||'The assistant is unavailable.');
     addBubble(data.answer,'bot');
   }catch(error){
     if(messages.lastElementChild?.textContent==='Thinking...')messages.lastElementChild.remove();
     addBubble(error.message,'bot');
   }finally{input.disabled=false;if(send)send.disabled=false;input.focus();}
 });
 document.querySelectorAll('.suggestion').forEach(b=>b.addEventListener('click',()=>{input.value=b.textContent;form.requestSubmit();}));
});
