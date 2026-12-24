import unittest
from pathlib import Path


MAIN = Path(__file__).resolve().parents[1] / "recovery/rc82/ojojarocho-informa-beta.php"


class TestRC82ConfigGuard(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.source = MAIN.read_text(encoding="utf-8")

    def test_deactivation_does_not_delete_configuration(self):
        self.assertNotIn("register_deactivation_hook", self.source)
        self.assertNotIn("delete_option('ojc53_web')", self.source)

    def test_activation_only_initializes_a_missing_option(self):
        guard = "get_option('ojc53_web',null)===null&&!ojc_write('ojc53_web',[])"
        self.assertIn(guard, self.source)
        self.assertNotIn("!ojc53_web()||!ojc_write('ojc53_web',[])", self.source)

    def test_patch_version(self):
        self.assertIn("Version: 4.0.0-rc.82.1", self.source)


if __name__ == "__main__":
    unittest.main()
