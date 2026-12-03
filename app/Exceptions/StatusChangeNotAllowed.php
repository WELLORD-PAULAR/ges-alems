<?php

namespace App\Exceptions;

use DomainException;

/**
 * A status change that the rules do not allow: the person may not make it, or
 * the status may not move that way. The message is written for people and says
 * what is allowed instead, so a caller can show it as it is.
 */
final class StatusChangeNotAllowed extends DomainException {}
