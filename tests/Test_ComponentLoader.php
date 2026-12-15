<?php

declare(strict_types=1);

namespace Vendi\Shared\WordPress\ComponentLoader\Tests;

use Symfony\Component\Filesystem\Path;
use Vendi\Shared\WordPress\ComponentLoader\VendiComponentLoader;

class Test_ComponentLoader extends test_base
{
    private function run_function_in_buffer_and_return(callable $func)
    {
        ob_start();
        $func();

        return ob_get_clean();
    }

    public function test__load_component_by_folder()
    {
        $expectedDir = Path::join($this->get_vfs_root()->url(), 'site');
        mkdir($expectedDir);
        $expectedFile = Path::join($expectedDir, 'test.php');
        $expectedContents = 'hello';

        file_put_contents($expectedFile, $expectedContents);

        $this->assertSame(
            $expectedContents,
            $this->run_function_in_buffer_and_return(
                function () {
                    VendiComponentLoader::load_component_by_folder('test', ['site']);
                }
            )
        );
    }

    public function test__load_component_by_folder__missing()
    {
        $expectedDir = Path::join($this->get_vfs_root()->url(), 'site');

        $this->assertStringContainsString(
            'Could not find template test in folder',
            $this->run_function_in_buffer_and_return(
                function () {
                    VendiComponentLoader::load_component_by_folder('test', ['site']);
                }
            )
        );
    }

    public function test__load_component_by_folder__custom_extension()
    {
        global $vendi_test_filters;
        $vendi_test_filters['vendi/component-loader/file-extensions'] = ['.twig'];

        $expectedDir = Path::join($this->get_vfs_root()->url(), 'site');
        mkdir($expectedDir);
        $expectedFile = Path::join($expectedDir, 'test.twig');
        $expectedContents = 'hello';

        file_put_contents($expectedFile, $expectedContents);

        $this->assertSame(
            $expectedContents,
            $this->run_function_in_buffer_and_return(
                function () {
                    VendiComponentLoader::load_component_by_folder('test', ['site']);
                }
            )
        );
    }

    public function test__load_component_component_with_state__legacy_fallback_passes_state()
    {
        // Regression for issue #5: with no v3/v2 hooks defined, the legacy
        // branch must hand $object_state to the template.
        $this->assertFalse(\function_exists('vendi_load_component_v3'));
        $this->assertFalse(\function_exists('vendi_maybe_load_component_component_v2'));

        $dir = Path::join($this->get_vfs_root()->url(), 'page-parts', 'component');
        mkdir($dir, 0777, true);
        file_put_contents(
            Path::join($dir, 'test.php'),
            '<?php echo $vendi_component_object_state[\'article\'] ?? \'missing\';'
        );

        $this->assertSame(
            'hello',
            $this->run_function_in_buffer_and_return(
                function () {
                    vendi_load_component_component_with_state('test', ['article' => 'hello']);
                }
            )
        );
    }

    public function test__load_component_by_folder__custom_extension__missing()
    {
        global $vendi_test_filters;
        $vendi_test_filters['vendi/component-loader/file-extensions'] = ['.twig'];

        $this->assertStringContainsString(
            'Could not find template test in folder',
            $this->run_function_in_buffer_and_return(
                function () {
                    VendiComponentLoader::load_component_by_folder('test', ['site']);
                }
            )
        );
    }
}