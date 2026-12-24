import json
import re
import unittest
from pathlib import Path
from urllib.parse import urlsplit


ROOT = Path(__file__).resolve().parents[1] / "recovery/rc82"


class TestRC82Recovery(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.manifest = json.loads((ROOT / "fuentes-recuperacion.json").read_text(encoding="utf-8"))
        cls.defaults = (ROOT / "reference/core/defaults.php").read_text(encoding="utf-8")
        cls.web53 = (ROOT / "reference/core/web53.php").read_text(encoding="utf-8")
        cls.guide = (ROOT / "RECUPERACION.md").read_text(encoding="utf-8")

    def test_expected_sources(self):
        self.assertEqual(set(self.manifest), {
            "www.notiver.com",
            "veracruzmunicipio.gob.mx",
            "palabrasclaras.mx",
            "e-veracruz.mx",
        })

    def test_catalog_hosts_and_feed_urls(self):
        catalog = set(re.findall(r"'([a-z0-9.-]+)'\s*=>\s*array\(", self.defaults))
        if "$catalog['www.notiver.com']" in self.web53:
            catalog.add("www.notiver.com")
        for host, row in self.manifest.items():
            with self.subTest(host=host):
                self.assertIn(host, catalog)
                self.assertEqual(set(row), {"feed", "article"})
                self.assertIsInstance(row["article"], bool)
                feed = urlsplit(row["feed"])
                self.assertEqual(feed.scheme, "https")
                self.assertEqual(feed.hostname, host)
                self.assertEqual(feed.query, "")
                self.assertEqual(feed.fragment, "")
                self.assertIsNone(feed.username)
                self.assertIsNone(feed.password)
                self.assertIsNone(feed.port)

    def test_default_feeds_are_preserved(self):
        for host in ("veracruzmunicipio.gob.mx", "palabrasclaras.mx", "e-veracruz.mx"):
            with self.subTest(host=host):
                match = re.search(r"\$out\['" + re.escape(host) + r"'\]\['feed'\]='([^']+)'", self.defaults)
                self.assertIsNotNone(match)
                self.assertEqual(self.manifest[host]["feed"], match.group(1))

    def test_article_flags_match_recovery_evidence(self):
        self.assertEqual({host: row["article"] for host, row in self.manifest.items()}, {
            "www.notiver.com": False,
            "veracruzmunicipio.gob.mx": False,
            "palabrasclaras.mx": True,
            "e-veracruz.mx": True,
        })

    def test_final_confirmation_controls_publication(self):
        self.assertIn("$c['enabled']=!empty($p['confirmed']);", self.web53)
        self.assertIn("Fuentes guardadas (", self.web53)
        self.assertIn("pero NO habilitado: falta marcar la casilla de confirmación final.", self.web53)

    def test_guide_has_immediate_stop_recovery(self):
        self.assertIn("Si arriba aparece **«Habilitada»**", self.guide)
        self.assertIn("pulsa inmediatamente **«Detener publicación y envíos»**", self.guide)
        self.assertIn("La detención conserva las fuentes guardadas.", self.guide)


if __name__ == "__main__":
    unittest.main()
