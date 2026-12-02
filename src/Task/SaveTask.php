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
use SilverStripe\Dev\BuildTask;
use SilverStripe\ORM\DataObject;

/**
 *
 * @author Hudhaifa Shatnawi <hudhaifa.shatnawi@gmail.com>
 * @version 1.0, Sep 26, 2016 - 11:44:06 AM
 */
class SaveTask
        extends BuildTask {

    protected string $title = 'Save Dataobject';

    /**
     * Rewrites every record of a class, so it is not offered in the browser
     */
    public static function canRunInBrowser(): bool {
        return false;
    }

    protected static string $description = 'Resave data objects to call onBeforeWrite';

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $clazz = (string) $input->getOption('c');
        // Only a DataObject class may be resaved: DataObject::get() would otherwise be handed any class name
        if (!$clazz || !class_exists($clazz) || !is_subclass_of($clazz, DataObject::class)) {
            $output->writeln('The c option must be the name of a DataObject class');

            return Command::FAILURE;
        }

        $objects = DataObject::get($clazz);

        foreach ($objects as $object) {
            $output->writeln(htmlspecialchars((string) $object->getTitle(), ENT_QUOTES));
            $object->onBeforeWrite();
            $object->write();
        }
        return Command::SUCCESS;
    }
    public function getOptions(): array
    {
        return [new InputOption('c', null, InputOption::VALUE_REQUIRED, 'Class name of the objects to save')];
    }

}
