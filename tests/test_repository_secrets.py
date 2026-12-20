import importlib.util
from pathlib import Path
import unittest

spec = importlib.util.spec_from_file_location('guard', Path(__file__).resolve().parents[1] / 'check_public_repo.py')
guard = importlib.util.module_from_spec(spec)
spec.loader.exec_module(guard)

class RepositoryScanTest(unittest.TestCase):
    def test_private_keys_and_live_provider_tokens_are_rejected(self):
        for value in ['AIza' + 'A' * 35, 'sb_secret_' + 'x' * 30, 'ghp_' + 'x' * 30, '-----BEGIN ' + 'PRIVATE KEY-----']:
            self.assertTrue(guard.findings('src/config.dart', value))

    def test_public_supabase_key_and_empty_example_config_are_allowed(self):
        self.assertEqual(guard.findings('main.dart', 'sb_publishable_' + 'x' * 32), [])
        self.assertEqual(guard.findings('.env.example', 'APP_KEY=\nDB_PASSWORD=\nMAIL_PASSWORD=null\n'), [])

    def test_empty_env_values_cannot_swallow_the_next_line(self):
        self.assertEqual(guard.findings('.env.example', 'APP_KEY=\nAPP_DEBUG=true\n'), [])
        self.assertTrue(guard.findings('.env.example', 'DB_PASSWORD=' + 'a-real-value' + '\n'))

    def test_real_login_literals_are_rejected_but_synthetic_fixtures_are_allowed(self):
        self.assertTrue(guard.findings('lib/login.dart', "_passwordController.text = '" + 'a-live-password' + "';"))
        self.assertEqual(guard.findings('test/auth_test.dart', "password: 'synthetic-pass'"), [])

    def test_errors_never_contain_the_detected_secret(self):
        secret = 'AIza' + 'A' * 35
        self.assertNotIn(secret, repr(guard.findings('src/key.dart', secret)))

if __name__ == '__main__':
    unittest.main()
