<?php

namespace App\Enums;


enum ScenicViews: string {

    use EnumToArray;

    case BAY_VIEW = 'bayView';
    case CANAL_VIEW = 'canalView';
    case COURTYARD_VIEW = 'courtyardView';
    case GARDEN_VIEW = 'gardenView';
    case HARBOUR_VIEW = 'harbourView';
    case MARINA_VIEW = 'marinaView';
    case OCEAN_VIEW = 'oceanView';
    case POOL_VIEW = 'poolView';
    case RIVER_VIEW = 'riverView';
    case VALLEY_VIEW = 'valleyView';
    case BEACH_VIEW = 'beachView';
    case CITY_SKYLINE_VIEW = 'citySkylineView';
    case DESERT_VIEW = 'desertView';
    case GOLF_COURSE_VIEW = 'golfCourseView';
    case LAKE_VIEW = 'lakeView';
    case MOUNTAIN_VIEW = 'mountainView';
    case PARK_VIEW = 'parkView';
    case RESORT_VIEW = 'resortView';
    case SEA_VIEW = 'seaView';
    case VINEYARD_VIEW = 'vineyardView';
}
