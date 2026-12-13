<?php

namespace App\Services\OpeningHours;

use RuntimeException;

/** Google could not be reached or returned hours this app cannot use. */
final class GooglePlacesException extends RuntimeException {}
