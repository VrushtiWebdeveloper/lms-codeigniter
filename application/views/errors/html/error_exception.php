<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// [FIX] In production, never show exception details to the browser.
// Stack traces and file paths expose your server structure to attackers.
// Details are written to application/logs/ instead.
if (ENVIRONMENT !== 'development'):
?>
<div style="border:1px solid #990000;padding-left:20px;margin:0 0 10px 0;">
    <h4>An error occurred</h4>
    <p>Something went wrong. Please try again or contact support.</p>
</div>
<?php else: ?>
<div style="border:1px solid #990000;padding-left:20px;margin:0 0 10px 0;">

<h4>An uncaught Exception was encountered</h4>

<p>Type: <?php echo htmlspecialchars(get_class($exception), ENT_QUOTES, 'UTF-8'); ?></p>
<p>Message: <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
<p>Filename: <?php echo htmlspecialchars($exception->getFile(), ENT_QUOTES, 'UTF-8'); ?></p>
<p>Line Number: <?php echo (int) $exception->getLine(); ?></p>

<?php if (defined('SHOW_DEBUG_BACKTRACE') && SHOW_DEBUG_BACKTRACE === TRUE): ?>

	<p>Backtrace:</p>
	<?php foreach ($exception->getTrace() as $error): ?>

		<?php if (isset($error['file']) && strpos($error['file'], realpath(BASEPATH)) !== 0): ?>

			<p style="margin-left:10px">
			File: <?php echo htmlspecialchars($error['file'], ENT_QUOTES, 'UTF-8'); ?><br />
			Line: <?php echo (int) $error['line']; ?><br />
			Function: <?php echo htmlspecialchars($error['function'], ENT_QUOTES, 'UTF-8'); ?>
			</p>
		<?php endif ?>

	<?php endforeach ?>

<?php endif ?>

</div>
<?php endif ?>