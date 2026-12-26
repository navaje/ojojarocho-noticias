import re
import unittest
from pathlib import Path
from zipfile import ZipFile


REPO = Path(__file__).resolve().parents[1]
ROOT = REPO / "tiktok-rc82"


class TestTikTokDrafts(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.module = (ROOT / "core/tiktok77.php").read_text(encoding="utf-8")
        cls.main = (ROOT / "ojojarocho-informa-beta.php").read_text(encoding="utf-8")
        cls.video = (ROOT / "core/video54.php").read_text(encoding="utf-8")
        cls.cycle = (ROOT / "core/cycle.php").read_text(encoding="utf-8")
        cls.web53 = (ROOT / "core/web53.php").read_text(encoding="utf-8")
        cls.loader = (ROOT / "test-loader/ojojarocho-tiktok-test.php").read_text(encoding="utf-8")

    def function_body(self, source, name, next_name):
        start = source.index("function " + name)
        end = source.index("function " + next_name, start)
        return source[start:end]

    def test_main_preserves_config_guard_and_loads_module(self):
        self.assertIn("get_option('ojc53_web',null)===null", self.main)
        self.assertNotIn("register_deactivation_hook(__FILE__,function(){delete_option('ojc53_web');});", self.main)
        self.assertIn("require_once __DIR__.'/core/official56.php';\n    require_once __DIR__.'/core/tiktok77.php';", self.main)
        self.assertIn("4.0.0-rc.82.1-tiktok77", self.main)

    def test_existing_cycles_and_panel_are_preserved(self):
        for stage in ("ojc_wx_cycle", "ojc54_cycle", "ojc72_cards_cycle", "ojc56_cycle", "ojc77_cycle"):
            self.assertIn(stage, self.cycle)
        self.assertIn("add_submenu_page('ojc-web'", self.module)
        self.assertIn("add_action('admin_menu','ojc77_menu',20)", self.module)
        self.assertIn("add_action('admin_post_ojc77_poll','ojc77_poll_action')", self.module)
        self.assertNotIn("ojc77", self.web53)
        self.assertEqual(self.web53, (ROOT / "reference/core/web53.php").read_text(encoding="utf-8"))
        self.assertEqual(self.video, (ROOT / "reference/core/video54.php").read_text(encoding="utf-8"))

    def test_independent_loader_does_not_replace_existing_plugin(self):
        self.assertIn("add_action('plugins_loaded','ojc77_test_loader',20)", self.loader)
        self.assertIn("WP_PLUGIN_DIR.'/ojojarocho-informa-beta/core/tiktok77.php'", self.loader)
        self.assertIn("function_exists('ojc77_panel')", self.loader)
        self.assertIn("function_exists('ojc53_web')", self.loader)
        self.assertNotIn("ojc77_cycle", self.loader)
        self.assertNotIn("register_deactivation_hook", self.loader)

    def test_only_draft_inbox_upload_is_used(self):
        self.assertIn("/v2/post/publish/inbox/video/init/", self.module)
        self.assertNotIn("/v2/post/publish/video/init/", self.module)
        self.assertIn("PULL_FROM_URL", self.module)
        self.assertNotIn("FILE_UPLOAD", self.module)
        self.assertNotIn("post_info", self.module)
        self.assertNotIn("privacy_level", self.module)

    def test_official_sample_is_fixed_separate_and_confirmed(self):
        self.assertIn(
            "https://sf16-va.tiktokcdn.com/obj/eden-va2/uvpapzpbxjH-aulauvJ-WV%5B%5B/ljhwZthlaukjlkulzlp/3min.mp4",
            self.module,
        )
        self.assertIn("add_action('admin_post_ojc77_sample','ojc77_sample_action')", self.module)
        action = self.function_body(self.module, "ojc77_sample_action", "ojc77_upload")
        self.assertIn("check_admin_referer('ojc77_sample')", action)
        self.assertIn("empty($_POST['confirm'])", action)
        self.assertNotIn("$_POST['video_url']", self.module)
        self.assertIn("Diagnóstico oficial ya registrado", self.module)

    def test_fixed_hosts_tls_and_no_redirects(self):
        self.assertIn("https://open.tiktokapis.com/v2/post/publish/inbox/video/init/", self.module)
        self.assertIn("https://www.tiktok.com/v2/auth/authorize/", self.module)
        self.assertIn("'redirection'=>0", self.module)
        self.assertIn("'sslverify'=>true", self.module)
        self.assertNotIn("open-upload.tiktokapis.com", self.module)

    def test_oauth_state_scopes_and_static_callback(self):
        self.assertIn("user.info.basic,video.upload", self.module)
        self.assertIn("https://ojojarocho.online/tiktok-oauth/", self.module)
        self.assertIn("random_bytes(32)", self.module)
        self.assertIn("hash_equals", self.module)
        self.assertIn("set_transient('ojc77_oauth_'", self.module)
        self.assertIn("'response_type'=>'code'", self.module)

    def test_secrets_are_not_logged_or_dumped(self):
        body = self.function_body(self.module, "ojc77_log", "ojc77_request")
        for secret in ("access_token", "refresh_token", "client_secret", "video_url", "sig"):
            self.assertNotIn(secret, body)
        for function in ("var_dump", "print_r", "error_log"):
            self.assertNotIn(function + "(", self.module)

    def test_manual_confirmation_and_safe_automatic_default(self):
        self.assertIn("'enabled'=>false,'auto'=>false", self.module)
        upload_action = self.function_body(self.module, "ojc77_upload_action", "ojc77_poll")
        self.assertIn("empty($_POST['confirm'])", upload_action)
        settings = self.function_body(self.module, "ojc77_settings_action", "ojc77_disconnect")
        self.assertIn("empty($_POST['confirm'])", settings)
        cycle = self.function_body(self.module, "ojc77_cycle", "ojc77_asset")
        self.assertIn("if(is_array($existing))continue;", cycle)
        self.assertIn("El reintento automático está detenido", self.module)

    def test_pending_limit_and_status_mapping(self):
        self.assertIn("ojc77_pending_count()>=5", self.module)
        self.assertIn("SEND_TO_USER_INBOX", self.module)
        self.assertIn("PUBLISH_COMPLETE", self.module)
        self.assertIn("FAILED", self.module)
        self.assertIn("$polled<3", self.module)
        self.assertIn("v_inbox_", self.module)

    def test_failure_diagnostics_do_not_require_a_new_upload(self):
        poll = self.function_body(self.module, "ojc77_poll", "ojc77_cycle")
        for expected in ("downloaded_bytes", "log_id", "descargados"):
            self.assertIn(expected, poll)
        action = self.function_body(self.module, "ojc77_poll_action", "ojc77_panel")
        self.assertIn("['pendiente','error']", action)
        self.assertIn("!empty($r['publish_id'])", action)
        self.assertNotIn("ojc77_upload(", action)

    def test_signed_asset_validation_and_range_support(self):
        asset = self.function_body(self.module, "ojc77_asset", "ojc77_stream")
        for expected in ("is_ssl", "hash_equals", "expires", "binding", "ojc77_variant", "ojc77_ready"):
            self.assertIn(expected, asset)
        stream = self.function_body(self.module, "ojc77_stream", "ojc77_menu")
        self.assertIn("HTTP_RANGE", stream)
        self.assertIn("Content-Range", stream)
        self.assertIn("Accept-Ranges", stream)
        self.assertNotIn("wp_redirect", stream)

    def test_video_constraints_and_caption(self):
        variant = self.function_body(self.module, "ojc77_variant", "ojc77_caption")
        self.assertIn("ojc54_media($id,$verify)", variant)
        self.assertIn("$length>180", variant)
        self.assertIn("$length<3", variant)
        self.assertIn("abs((float)($m['fps']??0)-24)>0.1", variant)
        caption = self.function_body(self.module, "ojc77_caption", "ojc77_slot")
        self.assertIn("ojc55_caption($job,'instagram')", caption)

    def test_media_endpoint_scopes_firewall_exception_to_signed_stream(self):
        media = (ROOT / "tiktok-media/media.php").read_text(encoding="utf-8")
        htaccess = (ROOT / "tiktok-media/.htaccess").read_text(encoding="utf-8")
        self.assertIn("dirname(__DIR__,4).'/wp-load.php'", media)
        self.assertIn("ojc77_stream()", media)
        self.assertIn("<Files \"media.php\">", htaccess)
        self.assertLess(htaccess.index("<Files \"media.php\">"), htaccess.index("SecRuleEngine Off"))
        self.assertLess(htaccess.index("SecRuleEngine Off"), htaccess.index("</Files>"))
        self.assertIn(
            "https://ojojarocho.online/wp-content/plugins/ojojarocho-informa-beta/tiktok-media/media.php",
            self.module,
        )

    def test_reference_files_remain_unmodified(self):
        reference_main = (ROOT / "reference/ojojarocho-informa-beta.php").read_text(encoding="utf-8")
        reference_video = (ROOT / "reference/core/video54.php").read_text(encoding="utf-8")
        reference_cycle = (ROOT / "reference/core/cycle.php").read_text(encoding="utf-8")
        self.assertNotIn("tiktok77", reference_main)
        self.assertNotIn("tiktok", reference_video.lower())
        self.assertNotIn("ojc77", reference_cycle)

    def test_no_common_credential_patterns(self):
        pattern = re.compile(r"DB_PASSWORD|SECURE_AUTH_KEY|BEGIN (RSA |OPENSSH )?PRIVATE KEY|AIza[0-9A-Za-z_-]{20,}")
        for path in ROOT.rglob("*"):
            if path.is_file() and path.suffix != ".zip":
                self.assertIsNone(pattern.search(path.read_text(encoding="utf-8", errors="ignore")), str(path))

    def test_delivery_zip_contains_only_additive_patch(self):
        archive_path = ROOT / "ojojarocho-tiktok-drafts-rc82.1.zip"
        self.assertTrue(archive_path.is_file())
        expected = {
            "ojojarocho-informa-beta/ojojarocho-informa-beta.php",
            "ojojarocho-informa-beta/core/cycle.php",
            "ojojarocho-informa-beta/core/tiktok77.php",
            "ojojarocho-informa-beta/tiktok-media/media.php",
            "ojojarocho-informa-beta/tiktok-media/.htaccess",
        }
        with ZipFile(archive_path) as archive:
            self.assertEqual(set(archive.namelist()), expected)
            self.assertIsNone(archive.testzip())
            for name in expected:
                relative = name.removeprefix("ojojarocho-informa-beta/")
                self.assertEqual(archive.read(name), (ROOT / relative).read_bytes(), name)

    def test_independent_test_zip_contains_only_new_files(self):
        archive_path = ROOT / "ojojarocho-tiktok-test.zip"
        self.assertTrue(archive_path.is_file())
        expected = {
            "ojojarocho-tiktok-test/ojojarocho-tiktok-test.php",
            "ojojarocho-informa-beta/core/tiktok77.php",
            "ojojarocho-informa-beta/tiktok-media/media.php",
            "ojojarocho-informa-beta/tiktok-media/.htaccess",
        }
        with ZipFile(archive_path) as archive:
            self.assertEqual(set(archive.namelist()), expected)
            self.assertIsNone(archive.testzip())
            self.assertEqual(
                archive.read("ojojarocho-tiktok-test/ojojarocho-tiktok-test.php"),
                (ROOT / "test-loader/ojojarocho-tiktok-test.php").read_bytes(),
            )
            self.assertEqual(
                archive.read("ojojarocho-informa-beta/core/tiktok77.php"),
                (ROOT / "core/tiktok77.php").read_bytes(),
            )
            for name in ("media.php", ".htaccess"):
                archived = "ojojarocho-informa-beta/tiktok-media/" + name
                self.assertEqual(archive.read(archived), (ROOT / "tiktok-media" / name).read_bytes())


if __name__ == "__main__":
    unittest.main()
