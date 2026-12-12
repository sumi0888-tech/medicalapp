<?php
if($op==='logout'){session_unset();
session_destroy();
respond(true);
}
