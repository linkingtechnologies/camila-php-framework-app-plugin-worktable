<?php
PHP_SAPI === 'cli' || exit;

// The pages as the server sends them. What they draw afterwards is in browser.php.

test('pages: every page of the menu opens, and only after signing in', function (TestApp $app) {
    $dashboards = wt_dashboards();
    check(count($dashboards) > 5, 'no page found in the menu');

    foreach (array('admin1', 'oper1') as $user) {
        $visitor = $app->login($user);
        foreach ($dashboards as $name) {
            $response = $visitor->get("index.php?dashboard=$name");
            same(200, $response->status, "$name for $user");
            check(!$response->isLoginForm(), "$name asks $user to sign in");
            check(preg_match('/<b>(Warning|Notice|Deprecated)<\/b>/', $response->body) === 0, "$name for $user shows a PHP error");
        }
    }
    foreach ($dashboards as $name) {
        check($app->visitor()->get("index.php?dashboard=$name")->isLoginForm(), "$name opens without signing in");
    }
});

test('pages: the user manual, in both languages', function (TestApp $app) {
    foreach (array('it', 'en') as $lang) {
        $response = $app->visitor()->get("plugins/worktable/guide.php?lang=$lang");
        same(200, $response->status, $lang);
        check(str_contains($response->body, 'Worktable'), "the manual in $lang is empty");
    }
});
