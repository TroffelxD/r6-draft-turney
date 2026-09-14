<?php

test('the application returns a successful response', function () {
    $response = $this->withoutVite()->get('/draft');

    $response->assertSuccessful();
});
