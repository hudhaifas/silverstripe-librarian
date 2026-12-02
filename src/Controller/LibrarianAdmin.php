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

use SilverStripe\Admin\ModelAdmin;
use SilverStripe\Forms\GridField\GridFieldDetailForm;
use SilverStripe\Subsites\Forms\GridFieldSubsiteDetailForm;

/**
 *
 * @author Hudhaifa Shatnawi <hudhaifa.shatnawi@gmail.com>
 * @version 1.0, Aug 27, 2016 - 10:41:51 AM
 */
class LibrarianAdmin
        extends ModelAdmin {

    private static $managed_models = array(
        'Book',
        'BookCopy',
        'BookVolume',
        'BookAuthor',
        'BookPublisher',
        'BookCategory',
        'BookFormat',
        'BooksCatalog',
        'BookLoan',
        'BookLoanArchive',
        'Patron'
    );
    private static $url_segment = 'library';
    private static $menu_title = "Library";
    private static $menu_icon = "hudhaifas/silverstripe-librarian: res/images/books.png";
    public $showImportForm = false;
    private static $model_class = 'Library';

    public function getEditForm($id = null, $fields = null) {
        $form = parent::getEditForm($id, $fields);

        $grid = $form->Fields()->dataFieldByName('Library');
        // The subsites-aware detail form only exists where silverstripe/subsites is installed
        if ($grid && class_exists(GridFieldSubsiteDetailForm::class)) {
            $grid->getConfig()->removeComponentsByType(GridFieldDetailForm::class);
            $grid->getConfig()->addComponent(new GridFieldSubsiteDetailForm());
        }

        return $form;
    }

}
