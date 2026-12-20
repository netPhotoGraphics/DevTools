<footer class="section" id="footer" role="contentinfo">
	<div class="wrapper clearfix">
		<div class="content full">
			<?php
			/* LegacyConverter v2.00.08.06.03 was here */
			if (function_exists('printLanguageSelector'))
				printLanguageSelector();
			?>
			<?php
			if (getOption('zj_copy')) {
				printf(getOption('zj_copy'), date("Y"));
				echo ' · ';
			}
			if (class_exists('RSS'))
				printRSSLink('Gallery', '', 'RSS', ' · ', false, 'rss-link');
			if (extensionEnabled('contact_form')) {
				printCustomPageURL(gettext('Contact us'), 'contact', '', '', ' · ');
			}
			print_SW_Link();
			?>
			<div id="footer-login">
				<?php
				if (function_exists('printUserLogin_out'))
					printUserLogin_out('', '');
				if (!npg_loggedin() && function_exists('printRegisterURL')) {
					printRegisterURL(gettext('Register for this site'), '', '');
				}
				?>
			</div>
		</div>
	</div>
</footer>

<?php npgFilters::apply('theme_body_close'); ?>
</body>
</html>
