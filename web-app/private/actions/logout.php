<?php
if($op==='logout'){qrEndSession();session_unset();
session_destroy();
respond(true);
}

