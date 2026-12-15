<?php
declare(strict_types=1);

namespace Cronyx\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Core\App;
use Cake\Core\Plugin;
use Cake\Utility\Filesystem;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Copies a template of the theme into the app to edit it there.
 *
 *     bin/cake cronyx copy                          lists the files
 *     bin/cake cronyx copy element/frontend/footer  copies one file
 *     bin/cake cronyx copy element/components       copies a folder
 *
 * The copies go to the same path in the app's `templates/` folder, which is
 * used before the theme when `AppView` uses `Cronyx\View\CronyxViewTrait`.
 */
class CopyCommand extends Command
{
    /**
     * @return string
     */
    public static function defaultName(): string
    {
        return 'cronyx copy';
    }

    /**
     * @return string
     */
    public static function getDescription(): string
    {
        return 'Copy a Cronyx template into the app to edit it there.';
    }

    /**
     * @param \Cake\Console\ConsoleOptionParser $parser Parser
     * @return \Cake\Console\ConsoleOptionParser
     */
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->setDescription(static::getDescription())
            ->addArgument('template', [
                'help' => 'File or folder below the theme\'s templates/, e.g. element/frontend/footer. '
                    . 'Without it the files are listed.',
            ])
            ->addOption('force', [
                'short' => 'f',
                'boolean' => true,
                'help' => 'Overwrite copies that already exist.',
            ]);
    }

    /**
     * @param \Cake\Console\Arguments $args Arguments
     * @param \Cake\Console\ConsoleIo $io Console
     * @return int
     */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $source = rtrim(Plugin::templatePath('Cronyx'), '/\\') . DIRECTORY_SEPARATOR;
        $target = App::path('templates')[0];
        $files = $this->templates($source);

        $name = $args->getArgument('template');
        if ($name === null || $name === '') {
            $io->out('Templates of the Cronyx theme (copy with: bin/cake cronyx copy <name>):');
            $mine = false;
            foreach ($files as $file) {
                $exists = is_file($target . str_replace('/', DIRECTORY_SEPARATOR, $file));
                $mine = $mine || $exists;
                $io->out('  ' . substr($file, 0, -4) . ($exists ? '  (the app\'s file is used)' : ''));
            }
            if ($mine) {
                $io->out('');
                $io->out('Files marked are in the app\'s templates/ already and replace the theme\'s.');
                $io->out('Delete them to use the theme again, or overwrite them with --force.');
            }

            return static::CODE_SUCCESS;
        }

        $name = trim(str_replace('\\', '/', $name), '/');
        if (str_ends_with($name, '.php')) {
            $name = substr($name, 0, -4);
        }
        $selected = array_values(array_filter(
            $files,
            fn(string $file): bool => $file === $name . '.php' || str_starts_with($file, $name . '/'),
        ));
        if ($selected === []) {
            $io->error(sprintf(
                'No template `%s` in the Cronyx theme. Run `bin/cake cronyx copy` for the list.',
                $name,
            ));

            return static::CODE_ERROR;
        }

        $filesystem = new Filesystem();
        $copied = 0;
        foreach ($selected as $file) {
            $to = $target . str_replace('/', DIRECTORY_SEPARATOR, $file);
            if (is_file($to) && !$args->getOption('force')) {
                $io->warning(sprintf('Skipped %s: it exists already (use --force to overwrite).', $to));
                continue;
            }
            $filesystem->mkdir(dirname($to));
            copy($source . str_replace('/', DIRECTORY_SEPARATOR, $file), $to);
            $io->success('Copied to ' . $to);
            $copied++;
        }
        if ($copied > 0) {
            $io->out('The copies are used once AppView uses Cronyx\View\CronyxViewTrait.');
        }

        return static::CODE_SUCCESS;
    }

    /**
     * PHP templates of the theme, relative to its templates/ folder, without bake templates.
     *
     * @param string $source Theme's templates/ folder
     * @return list<string>
     */
    protected function templates(string $source): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        );
        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($source)));
            if ($file->getExtension() === 'php' && !str_starts_with($relative, 'bake/')) {
                $files[] = $relative;
            }
        }
        sort($files);

        return $files;
    }
}
