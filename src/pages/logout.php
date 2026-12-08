<?php
if (is_post()) { $_SESSION = []; session_destroy(); }
redirect('/');
