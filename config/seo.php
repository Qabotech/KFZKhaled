<?php

/*
|--------------------------------------------------------------------------
| SEO meta per page
|--------------------------------------------------------------------------
|
| Single source of truth shared with the Vue app (resources/js/data/seo.json).
| Laravel renders these tags into the SPA shell so crawlers see them without
| running JavaScript; Vue updates them on client-side navigation.
|
*/

return json_decode(
    (string) file_get_contents(resource_path('js/data/seo.json')),
    true,
    flags: JSON_THROW_ON_ERROR,
);
