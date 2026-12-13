<?php
/** Publish the drafts of the latest job, like the button on the report screen. */
echo \Lingobridge\Jobs\JobService::publish( (int) ( $args[0] ?? \Lingobridge\Jobs\JobRepository::list( 1 )[0]['id'] ?? 1 ) ), " published\n";
