<?php

use Cms\Classes\ComponentBase;

class ComponentBaseTestComponent extends ComponentBase
{
    public function componentDetails()
    {
        return ['name' => 'Test', 'description' => 'Test'];
    }
}

/**
 * ComponentBaseTest covers the component base class.
 */
class ComponentBaseTest extends TestCase
{
    public function testUnknownMethodWithoutControllerThrowsMethodNotFound()
    {
        $component = new ComponentBaseTestComponent;

        $this->expectException(BadMethodCallException::class);

        $component->notARealMethod();
    }
}
