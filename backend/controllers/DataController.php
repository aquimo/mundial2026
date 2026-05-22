<?php
require_once __DIR__ . '/../models/DataProvider.php';

class DataController {
    private $dataProvider;
    
    public function __construct() {
        $this->dataProvider = new DataProvider();
    }
    
    public function getTeams() {
        return $this->dataProvider->getTeams();
    }
    
    public function getMatches() {
        return $this->dataProvider->getMatches();
    }
    
    public function getNews() {
        return $this->dataProvider->getNews();
    }
    
    public function getLiveMatches() {
        return $this->dataProvider->getLiveMatches();
    }
    
    public function getTodayMatches() {
        return $this->dataProvider->getTodayMatches();
    }
}
