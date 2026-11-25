#!/usr/bin/env bash
# Sets up the end-to-end test site (after `docker compose up`): installs WordPress, activates the theme and plugin
# (which create the site's pages, tables and roles), points the feeds at the test fixtures and adds test users.
# Safe to run again: it starts from a fresh install each time.
#
# Every WP-CLI command below runs in one WP-CLI container (a container per command took about a minute in all). The
# site is the one docker compose would pick here: COMPOSE_PROJECT_NAME and E2E_PORT choose another (see
# docker-compose.yml), and E2E_URL is its address.
set -euo pipefail
cd "$(dirname "$0")"
URL="${E2E_URL:-http://localhost:${E2E_PORT:-8888}}"

docker compose -f docker-compose.yml run --rm -T -e URL="$URL" cli bash -s <<'SETUP'
set -euo pipefail

# wait for the database and WordPress files
for i in $(seq 1 60); do
  if wp core version >/dev/null 2>&1; then break; fi
  sleep 2
done

wp db reset --yes >/dev/null
wp core install --url="$URL" --title="Careers & Industry (e2e)" --admin_user=admin --admin_password=admin-e2e-Pass1! --admin_email=admin@example.com --skip-email
wp rewrite structure '/%postname%/' --hard
wp option update timezone_string 'America/Chicago'

# the theme first (it creates the pages), then the plugin (collections, tables, roles, feeds)
wp theme activate careers-industry
wp eval 'ci_create_pages();'
wp plugin activate careers-industry-core
wp eval '$o = get_option( "cic_adv", [] ); $o["feed"] = "https://outlook.e2e.test/calendar.ics"; update_option( "cic_adv", $o );'
wp eval '$o = get_option( "cic_acct", [] ); $o["external"] = 1; update_option( "cic_acct", $o );' # partner and alumni sign-up open (the security tests sign up)
wp eval 'cic_jobs_fetch( true ); cic_adv_fetch( true );'

# one account of each kind (NetID people sign in with a password here: Shibboleth can't run in CI)
wp user create editor editor@example.com --role=editor --user_pass=editor-e2e-Pass1! --first_name=Eddie --last_name=Editor
wp user create contributor contributor@example.com --role=contributor --user_pass=contrib-e2e-Pass1! --first_name=Connie --last_name=Contributor
wp user create student student@illinois.edu --role=ci_student --user_pass=student-e2e-Pass1! --first_name=Ada --last_name=Student --display_name="Ada Student"
wp eval '$u = get_user_by( "login", "student" ); foreach ( [ "cic_major" => "id", "cic_grad_year" => (int) wp_date( "Y" ) + 1, "cic_onboarded" => time(), "cic_status" => "approved" ] as $k => $v ) update_user_meta( $u->ID, $k, $v ); if ( function_exists( "cic_record_agreement" ) ) cic_record_agreement( $u->ID );'
wp user create reviewer reviewer@illinois.edu --role=ci_faculty --user_pass=reviewer-e2e-Pass1! --first_name=Rae --last_name=Viewer --display_name="Rae Viewer"
wp eval '$u = get_user_by( "login", "reviewer" ); foreach ( [ "cic_onboarded" => time(), "cic_status" => "approved" ] as $k => $v ) update_user_meta( $u->ID, $k, $v ); if ( function_exists( "cic_record_agreement" ) ) cic_record_agreement( $u->ID );'

# more people for the portfolio review bookings: two more students (they book with a link, no PDF) and a second faculty
# member who reviews nobody
for n in student2 student3; do
  wp user create $n $n@illinois.edu --role=ci_student --user_pass=$n-e2e-Pass1! --first_name=Sam --last_name=$n --display_name="Sam $n"
  wp eval '$u = get_user_by( "login", "'$n'" ); foreach ( [ "cic_major" => "gd", "cic_grad_year" => (int) wp_date( "Y" ) + 1, "cic_onboarded" => time(), "cic_status" => "approved" ] as $k => $v ) update_user_meta( $u->ID, $k, $v ); if ( function_exists( "cic_record_agreement" ) ) cic_record_agreement( $u->ID );'
done
wp user create faculty2 faculty2@illinois.edu --role=ci_faculty --user_pass=faculty2-e2e-Pass1! --first_name=Fay --last_name=Culty --display_name="Fay Culty"
wp eval '$u = get_user_by( "login", "faculty2" ); foreach ( [ "cic_onboarded" => time(), "cic_status" => "approved" ] as $k => $v ) update_user_meta( $u->ID, $k, $v ); if ( function_exists( "cic_record_agreement" ) ) cic_record_agreement( $u->ID );'

# an employer partner and an alum (password accounts, like the NetID ones above): they book meetings, not advising
wp user create employer2 employer2@acme-e2e.example --role=ci_employer --user_pass=employer2-e2e-Pass1! --first_name=Emma --last_name=Ployer --display_name="Emma Ployer"
wp user create alum2 alum2@alum-e2e.example --role=ci_alumni --user_pass=alum2-e2e-Pass1! --first_name=Al --last_name=Umna --display_name="Al Umna"
wp eval 'foreach ( [ "employer2", "alum2" ] as $n ) { $u = get_user_by( "login", $n ); foreach ( [ "cic_onboarded" => time(), "cic_status" => "approved" ] as $k => $v ) update_user_meta( $u->ID, $k, $v ); if ( function_exists( "cic_record_agreement" ) ) cic_record_agreement( $u->ID ); } update_user_meta( get_user_by( "login", "employer2" )->ID, "cic_org_name", "Acme Labs" );'

# more partners for the Illinois Design Expo's Table Registrations: employer3 shares Acme Labs with employer2; Beta Co and
# Gamma Studio have one member each (no domains: other specs sign up new people at these domains)
wp user create employer3 employer3@acme-e2e.example --role=ci_employer --user_pass=employer3-e2e-Pass1! --first_name=Eli --last_name=Three --display_name="Eli Three"
wp user create employer4 employer4@beta-e2e.example --role=ci_employer --user_pass=employer4-e2e-Pass1! --first_name=Bea --last_name=Four --display_name="Bea Four"
wp user create employer5 employer5@gamma-e2e.example --role=ci_employer --user_pass=employer5-e2e-Pass1! --first_name=Gus --last_name=Five --display_name="Gus Five"
wp eval 'foreach ( [ "employer3", "employer4", "employer5" ] as $n ) { $u = get_user_by( "login", $n ); foreach ( [ "cic_onboarded" => time(), "cic_status" => "approved" ] as $k => $v ) update_user_meta( $u->ID, $k, $v ); if ( function_exists( "cic_record_agreement" ) ) cic_record_agreement( $u->ID ); } $acme = cic_org_create( "Acme Labs", "employer" ); $beta = cic_org_create( "Beta Co", "employer" ); $gamma = cic_org_create( "Gamma Studio", "employer" ); foreach ( [ "employer2" => $acme, "employer3" => $acme, "employer4" => $beta, "employer5" => $gamma ] as $n => $o ) cic_org_link( get_user_by( "login", $n )->ID, $o );'

# start the tests with an empty mailbox
wp eval 'ci_e2e_mail_clear();' >/dev/null
SETUP

# and an empty debug log
docker compose -f docker-compose.yml exec -T wordpress sh -c 'rm -f /var/www/html/wp-content/debug.log'
echo "Test site ready at $URL"
