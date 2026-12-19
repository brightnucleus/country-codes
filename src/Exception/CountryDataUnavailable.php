<?php

declare(strict_types=1);

namespace BrightNucleus\CountryCodes\Exception;

use BrightNucleus\Exception\RuntimeException;

final class CountryDataUnavailable extends RuntimeException implements CountryCodesException
{
}
