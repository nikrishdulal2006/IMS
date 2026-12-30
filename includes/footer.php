<?php
/**
 * Shared dashboard closing markup.
 */
?>
    </main>
</div>
<dialog class="confirm-dialog" id="app-confirm-dialog" aria-labelledby="confirm-title">
    <form method="dialog">
        <span class="confirm-dialog-icon" aria-hidden="true">!</span>
        <h2 id="confirm-title">Please confirm</h2>
        <p data-confirm-message>This action cannot be undone.</p>
        <div class="confirm-dialog-actions">
            <button type="submit" class="btn btn-ghost" value="cancel">Cancel</button>
            <button type="submit" class="btn btn-danger" value="confirm">Continue</button>
        </div>
    </form>
</dialog>
</body>
</html>