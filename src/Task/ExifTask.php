<?php

/*
 * MIT License
 *  
 * Copyright (c) 2016 Hudhaifa Shatnawi
 * 
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 * 
 * The above copyright notice and this permission notice shall be included in all
 * copies or substantial portions of the Software.
 * 
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 *  FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 *  OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
 * SOFTWARE.
 */

use Symfony\Component\Console\Input\InputInterface;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;
use SilverStripe\Assets\File;
use SilverStripe\Dev\BuildTask;

/**
 *
 * @author Hudhaifa Shatnawi <hudhaifa.shatnawi@gmail.com>
 * @version 1.0, Sep 26, 2016 - 8:54:17 AM
 */
class ExifTask
        extends BuildTask {

    protected string $title = 'Exif Orientation';
    protected static string $description = 'Fix images orientation based on the exif meta tag';
    private $quality = 85;

    private $output;

    /**
     * Writes to the task output, HTML-escaped
     */
    private function say($text, $newline = true) {
        $text = htmlspecialchars((string) $text, ENT_QUOTES);
        $newline ? $this->output->writeln($text) : $this->output->write($text);
    }

    /**
     * Rewrites files in place, so it is not offered in the browser
     */
    public static function canRunInBrowser(): bool {
        return false;
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $this->output = $output;

        // Stay inside the assets folder: resolve symlinks and ".." first, then require the result to sit under it
        $assets = realpath(ASSETS_PATH);
        $dir = realpath(ASSETS_PATH . '/' . ltrim((string) $input->getOption('dir'), '/'));
        if ($assets === false || $dir === false || ($dir !== $assets && strpos($dir . '/', $assets . '/') !== 0)) {
            $output->writeln('The dir option must be an existing folder inside assets');

            return Command::FAILURE;
        }

        $this->fixDir($dir);

        return Command::SUCCESS;
    }

    function fixDir($dir, $space = '') {
        $files = scandir($dir);
        $this->say($space . 'Dir: ' . $dir);

        foreach ($files as $file) {
            $path = $dir . '/' . $file;

            if (!in_array($file, array(".", "..")) && !is_link($path)) {
                if ($this->isImage($file)) {
                    $this->say($space . '  ' . $file, false);
                    $this->fixOrientation($path);
                } else if (is_dir($dir . DIRECTORY_SEPARATOR . $file)) {
                    $this->fixDir($dir . DIRECTORY_SEPARATOR . $file, $space . '  ');
                }
            }
        }
    }

    function isImage($file) {
        $fileExt = strtolower(File::get_file_extension($file));

        return in_array($fileExt, array('jpeg', 'jpg', 'JPEG', 'JPG'));
    }

    /**
     * Mobile image correction
     */
    function fixOrientation($imagePath) {
        //Read the JPEG image Exif data to get the Orientation value
        $exif = exif_read_data($imagePath);
        $orientation = @$exif['IFD0']['Orientation'];
        if (!$orientation) {
            $orientation = @$exif['Orientation'];
        }

        //Create a new image from file
        $source = @imagecreatefromjpeg($imagePath);
        if (!$source) {
            return;
        }

        $this->say(', orientation: ' . $orientation);
        if (!$orientation) {
//            $this->say('Write image file..');
            imagejpeg($source, $imagePath, $this->quality);  //save output to file system at full quality
            return;
        }

        switch ($orientation) {
            case 3:
                $modifiedImage = imagerotate($source, 180, 0);
                break;

            case 6:
                $modifiedImage = imagerotate($source, -90, 0);
                break;

            case 8:
                $modifiedImage = imagerotate($source, 90, 0);
                break;

            default:
                $modifiedImage = imagerotate($source, 0, 0);
                break;
        }

        $this->say('Write image file..');
        imagejpeg($modifiedImage, $imagePath, $this->quality);  //save output to file system at full quality
    }
    public function getOptions(): array
    {
        return [new InputOption('dir', null, InputOption::VALUE_REQUIRED, 'Sub directory of assets to fix')];
    }

}
