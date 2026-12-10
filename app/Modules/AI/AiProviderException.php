<?php

namespace App\Modules\AI;

use RuntimeException;

/** Kesalahan dari provider AI, dengan pesan yang aman ditampilkan ke admin. */
class AiProviderException extends RuntimeException {}
