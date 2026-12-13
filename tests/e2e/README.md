# End-to-end tests with the real WPML

Needs Docker. Paid plugins are never downloaded: `setup-wpml.php` expects your own WPML zip to be installed in the test site.

```
cd tests/e2e
./run.sh dc up -d                      # WordPress 7.2 on http://localhost:8095, WordPress 6.9 for unit tests, mock service
./run.sh sync e2e                      # copy the plugin into the site (repeat after every change)
./run.sh php e2e setup-wpml.php        # languages tr (default), en, ar, de
./run.sh php e2e seed.php              # sample content: blocks, classic, Elementor, ACF, SEO fields, menus
./run.sh wp e2e lingobridge translate --langs=en,ar --user=admin
./run.sh php e2e verify.php en         # exit code 1 when something is wrong
./run.sh php e2e publish.php 1 && ./run.sh php e2e verify.php en published
./run.sh php e2e edge.php              # service failures, long and unusual content
./run.sh php e2e fixes.php             # emptied ACF field, category link with #section
./run.sh php e2e roles.php             # REST permissions and the publish capability
./run.sh php e2e variants.php          # SEO and builder plugins switched off or swapped
PHPUNIT_VENDOR=/path/to/vendor ./unit.sh   # PHPUnit inside WordPress
./run.sh dc down -v                    # remove everything
```

The mock service (`mock-llm.js`, http://localhost:8096) answers like an OpenAI-compatible server and costs nothing.
`POST /control {"mode":"429","count":2}` makes it fail on purpose; the modes are listed at the top of the file.
