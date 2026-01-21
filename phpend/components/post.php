<?php
if (!isset($post)) return;
?>
<div class="post">
    <strong><?php echo htmlspecialchars($post['username']); ?>:</strong>
    <p><?php echo htmlspecialchars($post['content']); ?></p>
    
    </div>