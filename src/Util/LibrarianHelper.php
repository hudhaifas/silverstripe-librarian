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

use HudhaifaS\Barcode\Codabar;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\PaginatedList;
use SilverStripe\Assets\Folder;
use SilverStripe\Control\Director;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Security;
use SilverStripe\Assets\Image;

/**
 *
 * @author Hudhaifa Shatnawi <hudhaifa.shatnawi@gmail.com>
 * @version 1.0, Sep 6, 2016 - 9:28:31 PM
 */
class LibrarianHelper {

    private static $groups = array('librarians');
    private static $libraryID = 1310;
    private static $patronID = 2;
    private static $bookID = 3;

    /**
     * Checks if the given member is allowed to access the Library module 
     * 
     * @param type $member
     * @return type
     */
    public static function is_librarian($member = false) {
        // Get current member
        if (!$member) {
            $member = Security::getCurrentUser();
        }

        // Allow edit if member in the Librarians group
//        return $member && $member->inGroups(array('librarians'));
        return true;
//        return $member && $member->inGroups($this->config()->groups);
    }

    /**
     * Returns all books volumes listed in a catalog
     * 
     * @param type $catalogID
     * @return \ArrayList
     */
    public static function get_catalog_books($catalogID = false) {
        $all = BookVolume::get();
        $results = new ArrayList();

        if ($catalogID) {
            foreach ($all as $volume) {
                if ($volume->inCatalog($catalogID)) {
                    $results->push($volume);
                }
            }

            return $results;
        } else {
            return $all;
        }
    }

    public static function get_overdue() {
        $volumes = BookVolume::get();
        $results = new ArrayList();

        foreach ($volumes as $volume) {
            if ($volume->isOverDue()) {
                $results->push($volume);
            }
        }

        return $results;
    }

    /// Librarian Functions ///
    public static function lend_book($patron, $book) {
        if (!$patron || !$book) {
            return false;
        }
        if (!$patron->canBorrow()) {
            return false;
        }

        $loan = new BookLoan();

        $now = date('m-d-Y');
        $loan->LoanDate = $now;
        $loan->BookID = $book->ID;
        $loan->PatronID = $patron->ID;
        $loan->write();

        $book->LoanID = $loan->ID;
        $book->write();
    }

    public static function return_book($loan) {
        if (!$loan) {
            return;
        }

        $loan->delete();
//        $book = $loan->Book();
//        $book->LoanID = null;
//        $book->write();
//
//        $patron = $loan->Patron();
//        $patron->Loans()->remove($loan);
//
//        $patron->write();

//        die('Returned');
    }

    /// Search on catalog ///
    public static function search_catalog($request, $searchCriteria = array()) {
        $start = ($request->getVar('start')) ? (int) $request->getVar('start') : 0;
        $limit = 20; //$this->limits['catalog'];

        $context = singleton('BookVolume')->getDefaultSearchContext();
        $query = $context->getQuery($searchCriteria, null, array('start' => $start, 'limit' => $limit));
        $records = $context->getResults($searchCriteria, null, array('start' => $start, 'limit' => $limit));

        if ($records) {
//            $records = $this->getPaginated($records);
            $records = new PaginatedList($records, $request);
            $records->setPageStart($start);
            $records->setPageLength($limit);
            $records->setTotalItems($query->count());
        }

        return $records;
    }

    public static function search_books($request, $searchCriteria = array()) {
        $start = ($request->getVar('start')) ? (int) $request->getVar('start') : 0;
        $limit = 9; //$this->limits['catalog'];

        $context = singleton('Book')->getDefaultSearchContext();
        $query = $context->getQuery($searchCriteria, null, array('start' => $start, 'limit' => $limit));
        $records = $context->getResults($searchCriteria, null, array('start' => $start, 'limit' => $limit));

        if ($records) {
//            $records = $this->getPaginated($records);
            $records = new PaginatedList($records, $request);
            $records->setPageStart($start);
            $records->setPageLength($limit);
            $records->setTotalItems($query->count());
        }

        return $records;
    }

    public static function search_all_books($request, $term) {
        $records = array();

        // to fetch books that's name contains the given search term
        $books = DataObject::get('Book')->filterAny(array(
            'Name:PartialMatch' => $term,
        ));

        foreach ($books as $o) {
            $records[] = $o;
        }

        // to fetch authors that's name contains the given search term
        $authors = DataObject::get('BookAuthor')->filterAny(array(
            'NickName:PartialMatch' => $term,
            'FirstName:PartialMatch' => $term,
            'LastName:PartialMatch' => $term,
            'SurName:PartialMatch' => $term,
        ));

        foreach ($authors as $o) {
            foreach ($o->Books() as $b) {
                $records[] = $b;
            }
        }

        $result = new ArrayList($records);
        $result->removeDuplicates();
        return $result;
    }

    /**
     * Generates a barcode image
     * @return type
     */
    public static function generate_barcode($codabar) {
        // The code names the file, so it may only hold characters that are safe in a file name
        $codabar = (string) $codabar;
        if ($codabar === '' || preg_match('/[^A-Za-z0-9_-]/', $codabar)) {
            throw new \InvalidArgumentException('A barcode needs a code of letters, digits, "-" or "_"');
        }
        $safe = $codabar;

        $barcode = new Codabar();
        $barcode->setData($codabar);
        $barcode->setDimensions(600, 100);
        $barcode->draw();

        // Draw to a temp file and hand it to the asset store, so it lands wherever assets live (local or S3)
        $tmp = sys_get_temp_dir() . '/' . uniqid('barcode', true) . '.jpg';
        try {
            $barcode->save($tmp);

            $folder = Folder::find_or_make('/librarian/barcodes/');

            $image = new Image();
            $image->ParentID = $folder->ID;
            $image->Title = $codabar;
            $image->setFromLocalFile($tmp, 'librarian/barcodes/' . $safe . '.jpg');
            $image->write();
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }

        return $image->ID;
    }

}
