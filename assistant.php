<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_login();
$history=$pdo->prepare('SELECT role,message FROM ai_chat_messages WHERE user_id=? ORDER BY id ASC');
$history->execute([$_SESSION['user_id']]);
$messages=$history->fetchAll();
$pageTitle='AI Assistant'; require 'includes/header.php'; ?>
<section class="page-intro"><div class="eyebrow">THINK CLEARER, MOVE FORWARD</div><h1>AI Career Assistant</h1><p class="muted">Ask questions about career planning, skills and building your portfolio.</p></section>
<section class="chat-panel"><div class="chat-head"><div class="assistant-avatar">✧</div><div><b>CareerPath Assistant</b><small><i class="status-dot"></i> Gemini-powered career guidance</small></div><span class="subtle-tag">AI</span></div><div class="chat-history-bar"><div><b>Chat history</b><small>Sent questions save immediately; answers are restored when you return.</small></div><span class="subtle-tag"><?=count($messages)?> saved messages</span></div><div class="chat-messages" id="chatMessages" aria-live="polite"><div class="chat-bubble bot">Hi <?=e(current_user_name())?>! Ask me about your career, skills, resume or next project.</div><?php foreach($messages as $m): ?><div class="chat-bubble <?=$m['role']==='user'?'user':'bot'?>"><?=e($m['message'])?></div><?php endforeach; ?></div><div class="suggestions"><button class="suggestion">Analyze my current career fit</button><button class="suggestion">What should I add to my portfolio?</button><button class="suggestion">Create a skill-building plan for my target role</button></div><form id="chatForm" class="chat-input"><input id="chatInput" placeholder="Ask about your career journey..." autocomplete="off" required><button class="btn primary" id="chatSend">Send ↑</button></form><p class="chat-disclaimer">AI guidance can contain mistakes. Verify important career and hiring decisions.</p></section>
<?php require 'includes/footer.php'; ?>
