<?php

namespace App\Support;

use App\Models\CatalogItem;
use Illuminate\Support\Number;

/**
 * The catalogue-style lists of the reference panel (workouts, diet, community, challenges, wallet, e-commerce and
 * campaigns). Each kind is one list of catalog_items, with the form fields, list columns and bulk actions it has there.
 *
 * Field types: text, textarea, number, integer, date, datetime, select, multiselect, boolean, url, email, tel, image,
 * trainer (one of the gym's trainers), client (a member or enquiry code) and parent (an item of another kind).
 * A field with a column is stored in that column of catalog_items; the others are kept in its data.
 */
class CatalogOptions
{
    public const array GOALS = ['Muscle Gain' => 'Muscle Gain', 'Weight Loss' => 'Weight Loss', 'Fat Loss' => 'Fat Loss', 'Build Body strength' => 'Build Body strength', 'General Fitness' => 'General Fitness', 'Endurance' => 'Endurance', 'Flexibility' => 'Flexibility'];

    public const array LEVELS = ['Beginner' => 'Beginner', 'Intermediate' => 'Intermediate', 'Advanced' => 'Advanced'];

    public const array DIET_LEVELS = ['General' => 'General', 'Beginner' => 'Beginner', 'Intermediate' => 'Intermediate', 'Advanced' => 'Advanced'];

    public const array DAYS = ['1' => '1 Days a week', '2' => '2 Days a week', '3' => '3 Days a week', '4' => '4 Days a week', '5' => '5 Days a week', '6' => '6 Days a week', '7' => '7 Days a week'];

    public const array UNITS = ['unit' => 'unit', 'gm' => 'gm', 'ml' => 'ml', 'cup' => 'cup', 'bowl' => 'bowl', 'piece' => 'piece', 'slice' => 'slice', 'tbsp' => 'tbsp', 'tsp' => 'tsp'];

    public const array EXERCISE_TYPES = ['Weight Training' => 'Weight Training', 'Cardio' => 'Cardio', 'Core' => 'Core', 'Stretching' => 'Stretching', 'Functional Training' => 'Functional Training', 'HIIT' => 'HIIT', 'Yoga' => 'Yoga', 'Crossfit' => 'Crossfit'];

    public const array BODY_PARTS = ['Chest' => 'Chest', 'Shoulder' => 'Shoulder', 'Arms' => 'Arms', 'Triceps' => 'Triceps', 'Back' => 'Back', 'Biceps' => 'Biceps', 'Full Body' => 'Full Body', 'Legs' => 'Legs', 'Quadriceps' => 'Quadriceps', 'Calves' => 'Calves', 'Hamstrings' => 'Hamstrings', 'Cardio' => 'Cardio', 'Abs' => 'Abs', 'Neck' => 'Neck', 'Hand & Forearm' => 'Hand & Forearm', 'Hip' => 'Hip', 'Knee & Thighs' => 'Knee & Thighs', 'Glutes' => 'Glutes', 'Hip Flexor' => 'Hip Flexor', 'Obliques' => 'Obliques', 'Lats' => 'Lats', 'Trapezius' => 'Trapezius', 'Lower Back' => 'Lower Back', 'Adductors' => 'Adductors', 'Wrist' => 'Wrist', 'Upper Body' => 'Upper Body', 'Lower Body' => 'Lower Body', 'Core' => 'Core'];

    public const array POST_STATUSES = ['pending' => 'Pending', 'active' => 'Active', 'declined' => 'Declined'];

    public const array CLIENT_LEVELS = ['0' => 'LEVEL 0', '1' => 'LEVEL 1', '2' => 'LEVEL 2', '3' => 'LEVEL 3'];

    public const array GST_TYPES = ['INCLU' => 'Inclusive', 'EXCLU' => 'Exclusive'];

    public const array PAYMENT_TYPES = ['Online' => 'Online', 'Cash' => 'Cash', 'Card' => 'Card', 'UPI' => 'UPI'];

    public const array PAYMENT_STATUSES = ['Paid' => 'Paid', 'Pending' => 'Pending', 'Cancelled' => 'Cancelled', 'Failed' => 'Failed'];

    public const array ORDER_STATUSES = ['Pending' => 'Pending', 'Confirmed' => 'Confirmed', 'Collected' => 'Collected', 'Cancelled' => 'Cancelled'];

    public const array ORDER_TYPES = ['Delivery' => 'Delivery', 'Pickup' => 'Pickup'];

    public const array TRANSACTION_TYPES = ['Credit' => 'Credit', 'Debit' => 'Debit'];

    public const array REDEEM_STATUSES = ['Pending' => 'Pending', 'Delivered' => 'Delivered', 'Cancelled' => 'Cancelled'];

    public const array MESSAGE_SOURCES = ['bill_admin' => 'ON BILL CREATION - ADMIN', 'bill_api' => 'ON BILL CREATION - API', 'direct_old' => 'SEND DIRECT WHATSAPP BUTTON - OLD', 'direct_admin' => 'SEND DIRECT WHATSAPP BUTTON - ADMIN', 'expiry_cron' => 'ON EXPIRY CRON', 'expiry_system' => 'SYSTEM - ON EXPIRY MESSAGE', 'enquiry' => 'ON ENQUIRY'];

    public const array MEMBERSHIP_TYPES = ['gym' => 'GYM', 'pt' => 'PT', 'both' => 'Both'];

    private const array PLAN = [
        'name' => ['label' => 'Plan Name', 'type' => 'text', 'required' => true, 'column' => 'name'],
        'trainer' => ['label' => 'Trainer Name', 'type' => 'trainer', 'column' => 'user_id'],
        'days' => ['label' => 'Days of Weeks', 'type' => 'select', 'options' => 'DAYS'],
        'goal' => ['label' => 'Goal', 'type' => 'select', 'options' => 'GOALS', 'required' => true],
        'level' => ['label' => 'Level', 'type' => 'select', 'options' => 'LEVELS', 'required' => true],
        'description' => ['label' => 'Description', 'type' => 'textarea'],
        'schedule' => ['label' => 'Day wise plan', 'type' => 'textarea', 'max' => 20000, 'hint' => 'One line per day, e.g. "Day 1: Bench press 4x10, Incline press 3x12".'],
        'is_public' => ['label' => 'Public Plan', 'type' => 'boolean', 'column' => 'is_public'],
        'is_active' => ['label' => 'Is Active', 'type' => 'boolean', 'column' => 'is_active', 'default' => true],
    ];

    private const array NUTRITION = [
        'quantity' => ['label' => 'Quantity', 'type' => 'number', 'required' => true],
        'units' => ['label' => 'Quantity Units', 'type' => 'select', 'options' => 'UNITS', 'required' => true],
        'proteins' => ['label' => 'Proteins In gm', 'type' => 'number'],
        'fats' => ['label' => 'Fats In gm', 'type' => 'number'],
        'carbs' => ['label' => 'Carbs In gm', 'type' => 'number'],
        'fibers' => ['label' => 'Fibers In gm', 'type' => 'number'],
        'calorie' => ['label' => 'Calorie', 'type' => 'number', 'required' => true],
    ];

    private const array RECIPE = [
        'notes' => ['label' => 'Notes', 'type' => 'textarea'],
        'pdf_link' => ['label' => 'PDF Link', 'type' => 'url'],
        'prep_time' => ['label' => 'Prep Time (minutes)', 'type' => 'integer'],
        'image' => ['label' => 'Image', 'type' => 'image', 'column' => 'image_path'],
        'is_veg' => ['label' => 'Is Veg', 'type' => 'boolean'],
    ];

    private const array ACTIVE_TOGGLE = ['is_active' => ['label' => 'Is Active', 'type' => 'boolean', 'column' => 'is_active', 'default' => true]];

    private const array ACTIVATE = ['delete' => 'Delete', 'deactivate' => 'Deactivate', 'activate' => 'Activate'];

    /**
     * @var array<string, array{title: string, heading: string, singular: string, fields: array<string, array<string, mixed>>, columns: array<string, string>, actions: array<string, string>, tabs?: string, filters?: list<string>, code?: string, creatable?: bool, print?: bool, import?: list<string>, summary?: bool, csv?: bool}>
     */
    public const array KINDS = [
        'workout-plans' => [
            'title' => 'My Workout Plans', 'heading' => 'Workout plans Listing', 'singular' => 'Workout Plan',
            'fields' => self::PLAN,
            'columns' => ['Plan Name' => 'name', 'Trainer Name' => 'trainer', 'Days of Weeks' => 'days', 'Goal' => 'goal', 'Level' => 'level', 'Status Public Plan' => 'is_public', 'Status' => 'is_active'],
            'actions' => self::ACTIVATE,
        ],
        'diet-plans' => [
            'title' => 'My Diet Plans', 'heading' => 'Diet plans Listing', 'singular' => 'Diet Plan',
            'fields' => [...self::PLAN, 'level' => ['label' => 'Level', 'type' => 'select', 'options' => 'DIET_LEVELS', 'required' => true], 'calories' => ['label' => 'Calories per day (kcal)', 'type' => 'integer'], 'schedule' => ['label' => 'Meal plan', 'type' => 'textarea', 'max' => 20000, 'hint' => 'One line per meal, e.g. "Breakfast (8 AM): Oats 50 gm, 2 boiled eggs".']],
            'columns' => ['Plan Name' => 'name', 'Trainer Name' => 'trainer', 'Days of Weeks' => 'days', 'Goal' => 'goal', 'Level' => 'level', 'Status Public Plan' => 'is_public', 'Status' => 'is_active'],
            'actions' => self::ACTIVATE,
            'print' => true,
        ],
        'diet-foods' => [
            'title' => 'Verify Diet Food Listing', 'heading' => 'Diet Food Listing', 'singular' => 'Diet Food',
            'fields' => ['name' => ['label' => 'Item Name', 'type' => 'text', 'required' => true, 'column' => 'name'], ...self::NUTRITION, 'is_veg' => ['label' => 'Is Veg', 'type' => 'boolean'], 'is_verified' => ['label' => 'Is Verified', 'type' => 'boolean', 'column' => 'is_active']],
            'columns' => ['Item Name' => 'name', 'Quantity' => 'quantity', 'Quantity Units' => 'units', 'Proteins In gm' => 'proteins', 'Fats In gm' => 'fats', 'Carbs In gm' => 'carbs', 'Fibers In gm' => 'fibers', 'Calorie' => 'calorie', 'Is Veg' => 'is_veg', 'Is Verified' => 'is_active'],
            'actions' => ['delete' => 'Delete', 'deactivate' => 'Unverify', 'activate' => 'Verify'],
        ],
        'client-recipes' => [
            'title' => 'Verify Diet Recipe Listing', 'heading' => 'Verify Client Diet Recipe', 'singular' => 'Client Recipe',
            'fields' => ['client' => ['label' => 'Customer Code', 'type' => 'client', 'required' => true, 'column' => 'enquiry_id'], 'name' => ['label' => 'Item Name', 'type' => 'text', 'required' => true, 'column' => 'name'], ...self::NUTRITION, ...self::RECIPE, 'is_verified' => ['label' => 'Is Verified', 'type' => 'boolean', 'column' => 'is_active', 'default' => false]],
            'columns' => ['Item Name' => 'name', 'Customer Name' => 'client', 'Quantity' => 'quantity', 'Quantity Units' => 'units', 'Proteins In gm' => 'proteins', 'Fats In gm' => 'fats', 'Carbs In gm' => 'carbs', 'Fibers In gm' => 'fibers', 'Calorie' => 'calorie', 'PrepTime' => 'prep_time', 'Image' => 'image', 'Is Veg' => 'is_veg', 'Is Verified' => 'is_active'],
            'actions' => ['delete' => 'Delete', 'deactivate' => 'Disapprove', 'activate' => 'Approve'],
            'tabs' => 'verified',
        ],
        'recipes' => [
            'title' => 'Recipe Listing', 'heading' => 'Recipe Listing', 'singular' => 'Recipe',
            'fields' => ['name' => ['label' => 'Recipe Name', 'type' => 'text', 'required' => true, 'column' => 'name'], ...self::NUTRITION, ...self::RECIPE, 'ingredients' => ['label' => 'Ingredients & Method', 'type' => 'textarea', 'max' => 20000], ...self::ACTIVE_TOGGLE],
            'columns' => ['Recipe Name' => 'name', 'Quantity' => 'quantity', 'Quantity Units' => 'units', 'Proteins In gm' => 'proteins', 'Fats In gm' => 'fats', 'Carbs In gm' => 'carbs', 'Calorie' => 'calorie', 'PrepTime' => 'prep_time', 'Is Veg' => 'is_veg', 'Status' => 'is_active'],
            'actions' => self::ACTIVATE,
            'import' => ['name', 'quantity', 'units', 'proteins', 'fats', 'carbs', 'fibers', 'calorie', 'prep_time', 'is_veg', 'notes'],
        ],
        'exercises' => [
            'title' => 'Exercise List', 'heading' => 'Exercise Listing', 'singular' => 'Exercise',
            'fields' => [
                'name' => ['label' => 'Exercise Name', 'type' => 'text', 'required' => true, 'column' => 'name'],
                'exercise_type' => ['label' => 'Exercise Type', 'type' => 'select', 'options' => 'EXERCISE_TYPES', 'required' => true],
                'body_part' => ['label' => 'Body Part', 'type' => 'select', 'options' => 'BODY_PARTS', 'required' => true],
                'video_url' => ['label' => 'Video URL', 'type' => 'url'],
                'image' => ['label' => 'Exercise Image', 'type' => 'image', 'column' => 'image_path'],
                'instructions' => ['label' => 'Instructions', 'type' => 'textarea'],
                'is_active' => ['label' => 'Include in App', 'type' => 'boolean', 'column' => 'is_active', 'default' => true],
            ],
            'columns' => ['Exercise Name' => 'name', 'Fitness center' => 'branch', 'Exercise Type' => 'exercise_type', 'Body Part' => 'body_part', 'In App' => 'is_active'],
            'actions' => ['delete' => 'Delete', 'deactivate' => 'Exclude in App', 'activate' => 'Include in App'],
            'filters' => ['body_part'],
        ],
        'auditions' => [
            'title' => 'Audition List', 'heading' => 'Audition Listing', 'singular' => 'Audition',
            'fields' => [
                'name' => ['label' => 'Audition Name', 'type' => 'text', 'required' => true, 'column' => 'name'],
                'client' => ['label' => 'Customer Code', 'type' => 'client', 'required' => true, 'column' => 'enquiry_id'],
                'media_url' => ['label' => 'Audition Media URL', 'type' => 'url', 'required' => true],
                'customer_note' => ['label' => 'Customer Note', 'type' => 'textarea'],
                'trainer' => ['label' => 'Trainer Name', 'type' => 'trainer', 'column' => 'user_id'],
                'trainer_note' => ['label' => 'Trainer Note', 'type' => 'textarea'],
            ],
            'columns' => ['Audition Media' => 'media_url', 'Audition Name' => 'name', 'Customer Name' => 'client', 'Customer Note' => 'customer_note', 'Trainer Name' => 'trainer', 'Trainer Note' => 'trainer_note'],
            'actions' => ['delete' => 'Delete'],
        ],
        'community-posts' => [
            'title' => 'Community', 'heading' => 'Community Posts', 'singular' => 'Post',
            'fields' => [
                'name' => ['label' => 'Post Title', 'type' => 'text', 'required' => true, 'column' => 'name'],
                'body' => ['label' => 'Post', 'type' => 'textarea', 'required' => true],
                'image' => ['label' => 'Post Image', 'type' => 'image', 'column' => 'image_path'],
                'client' => ['label' => 'Posted By (Customer Code)', 'type' => 'client', 'column' => 'enquiry_id', 'hint' => 'Leave empty to post as the fitness center.'],
                'status' => ['label' => 'Status', 'type' => 'select', 'options' => 'POST_STATUSES', 'required' => true, 'column' => 'status', 'default' => 'active'],
            ],
            'columns' => ['Post' => 'name', 'Posted By' => 'author', 'Posted On' => 'created_at', 'Status' => 'status'],
            'actions' => ['delete' => 'Delete', 'decline' => 'Decline', 'accept' => 'Accept'],
            'tabs' => 'status',
        ],
        'challenges' => [
            'title' => 'Challenge List', 'heading' => 'Challenges Listing', 'singular' => 'Challenge',
            'fields' => [
                'name' => ['label' => 'Challenge Name', 'type' => 'text', 'required' => true, 'column' => 'name'],
                'description' => ['label' => 'Description', 'type' => 'textarea'],
                'video_url' => ['label' => 'Video URL', 'type' => 'url'],
                'image' => ['label' => 'Image', 'type' => 'image', 'column' => 'image_path'],
                'starts_on' => ['label' => 'Challenge Start Date', 'type' => 'date', 'required' => true, 'column' => 'starts_on'],
                'ends_on' => ['label' => 'Challenge End Date', 'type' => 'date', 'required' => true, 'column' => 'ends_on', 'after' => 'starts_on'],
                'terms' => ['label' => 'Terms & Conditions', 'type' => 'textarea', 'required' => true, 'hint' => 'Provided terms & conditions will only apply for challenge.'],
                'tasks' => ['label' => 'Challenge Tasks', 'type' => 'textarea', 'hint' => 'Optional. One task per line.'],
                'client_level' => ['label' => 'Client Challenge Level', 'type' => 'select', 'options' => 'CLIENT_LEVELS', 'required' => true, 'default' => '0'],
                ...self::ACTIVE_TOGGLE,
            ],
            'columns' => ['Challenge Name' => 'name', 'Start Date' => 'starts_on', 'End Date' => 'ends_on', 'Status' => 'is_active'],
            'actions' => self::ACTIVATE,
            'tabs' => 'dates',
        ],
        'challenge-teams' => [
            'title' => 'Team List', 'heading' => 'Teams Listing', 'singular' => 'Team',
            'fields' => [
                'name' => ['label' => 'Team Name', 'type' => 'text', 'required' => true, 'column' => 'name'],
                'challenge' => ['label' => 'Select Challenge', 'type' => 'parent', 'parent' => 'challenges', 'required' => true, 'column' => 'parent_id'],
                ...self::ACTIVE_TOGGLE,
            ],
            'columns' => ['Team Name' => 'name', 'Challenge Name' => 'parent', 'Created by' => 'creator'],
            'actions' => self::ACTIVATE,
            'tabs' => 'active',
        ],
        'wallet-categories' => [
            'title' => 'Category List', 'heading' => 'Wallet Category Listing', 'singular' => 'Category',
            'fields' => ['name' => ['label' => 'Category Name', 'type' => 'text', 'required' => true, 'column' => 'name'], 'description' => ['label' => 'Category Description', 'type' => 'textarea'], ...self::ACTIVE_TOGGLE],
            'columns' => ['Category Name' => 'name', 'Category Code' => 'code', 'Status' => 'is_active', 'Created by' => 'creator'],
            'actions' => self::ACTIVATE,
            'code' => 'WC',
        ],
        'activity-plans' => [
            'title' => 'My Activity Plans', 'heading' => 'Activity Listing', 'singular' => 'Activity',
            'fields' => [
                'name' => ['label' => 'Activity Name', 'type' => 'text', 'required' => true, 'column' => 'name'],
                'price' => ['label' => 'Activity Price', 'type' => 'number', 'required' => true, 'column' => 'amount'],
                'description' => ['label' => 'Activity Description', 'type' => 'textarea'],
                'is_one_time' => ['label' => 'Is One time', 'type' => 'boolean', 'hint' => 'One time activities are charged once; the others are charged per hour.'],
                'duration_hours' => ['label' => 'Activity Duration (hourly basis)', 'type' => 'number'],
                'category' => ['label' => 'Activity Category', 'type' => 'parent', 'parent' => 'wallet-categories', 'required' => true, 'column' => 'parent_id'],
                ...self::ACTIVE_TOGGLE,
            ],
            'columns' => ['Activity Name' => 'name', 'Activity Code' => 'code', 'Activity Category' => 'parent', 'Status' => 'is_active', 'Price' => 'amount', 'Created by' => 'creator'],
            'actions' => self::ACTIVATE,
            'code' => 'AC',
            'filters' => ['parent_id'],
        ],
        'activity-sessions' => [
            'title' => 'Activity Traffic', 'heading' => 'Activity Traffic Insights', 'singular' => 'Activity Session',
            'fields' => [
                'client' => ['label' => 'Customer Code', 'type' => 'client', 'required' => true, 'column' => 'enquiry_id'],
                'activity' => ['label' => 'Activity', 'type' => 'parent', 'parent' => 'activity-plans', 'required' => true, 'column' => 'parent_id'],
                'started_at' => ['label' => 'Start Time', 'type' => 'datetime', 'required' => true],
                'ended_at' => ['label' => 'End Time', 'type' => 'datetime', 'required' => true, 'after' => 'started_at'],
            ],
            'columns' => ['Name' => 'client', 'Activity' => 'parent', 'Time Duration' => 'duration', 'Start Time' => 'started_at', 'End Time' => 'ended_at', 'Time Consumed' => 'consumed', 'Amount' => 'amount'],
            'actions' => ['delete' => 'Delete'],
            'filters' => ['parent_id', 'period'],
        ],
        'wallet-transactions' => [
            'title' => 'Wallet Register', 'heading' => 'Wallet Register Listing', 'singular' => 'Wallet Transaction',
            'fields' => [
                'client' => ['label' => 'Customer Code', 'type' => 'client', 'required' => true, 'column' => 'enquiry_id'],
                'amount' => ['label' => 'Transaction Amount', 'type' => 'number', 'required' => true, 'column' => 'amount'],
                'type' => ['label' => 'Transaction Type', 'type' => 'select', 'options' => 'TRANSACTION_TYPES', 'required' => true, 'column' => 'status', 'default' => 'Credit'],
                'transacted_on' => ['label' => 'Transaction Date', 'type' => 'date', 'required' => true, 'column' => 'starts_on'],
                'notes' => ['label' => 'Notes', 'type' => 'textarea'],
            ],
            'columns' => ['Customer Name' => 'client', 'Client Rep' => 'creator', 'Transaction Date' => 'starts_on', 'Transaction Amount' => 'amount', 'Transaction Type' => 'status'],
            'actions' => ['delete' => 'Delete'],
            'filters' => ['period', 'created_by'],
            'csv' => true,
        ],
        'stores' => [
            'title' => 'Store List', 'heading' => 'Store Listing', 'singular' => 'Store',
            'fields' => [
                'name' => ['label' => 'Store Name', 'type' => 'text', 'required' => true, 'column' => 'name'],
                'company_name' => ['label' => 'Company Name', 'type' => 'text', 'required' => true],
                'tagline' => ['label' => 'Tagline', 'type' => 'text'],
                'description' => ['label' => 'Description', 'type' => 'textarea'],
                'image' => ['label' => 'Store Logo', 'type' => 'image', 'column' => 'image_path'],
                'address_1' => ['label' => 'Address One', 'type' => 'text'],
                'address_2' => ['label' => 'Address Two', 'type' => 'text'],
                'city' => ['label' => 'City', 'type' => 'text'],
                'state' => ['label' => 'State', 'type' => 'text'],
                'country' => ['label' => 'Country', 'type' => 'text'],
                'gst_no' => ['label' => 'GST No.', 'type' => 'text', 'max' => 20],
                'gst_type' => ['label' => 'GST Type', 'type' => 'select', 'options' => 'GST_TYPES'],
                'packaging_charges' => ['label' => 'Packaging Charges', 'type' => 'number'],
                'min_amount_for_delivery' => ['label' => 'Minimum Amount To Apply Delivery Charge', 'type' => 'number', 'hint' => 'Orders that reach this amount are delivered without a delivery charge.'],
                'contact_no' => ['label' => 'Contact No.', 'type' => 'tel'],
                'landline_no' => ['label' => 'Landline No.', 'type' => 'tel'],
                'whatsapp_no' => ['label' => 'Whatsapp No.', 'type' => 'tel'],
                'website' => ['label' => 'Website Link', 'type' => 'url'],
                'facebook' => ['label' => 'Facebook Link', 'type' => 'url'],
                'instagram' => ['label' => 'Instagram Link', 'type' => 'url'],
                'twitter' => ['label' => 'Twitter Link', 'type' => 'url'],
                'youtube' => ['label' => 'Youtube Link', 'type' => 'url'],
                ...self::ACTIVE_TOGGLE,
            ],
            'columns' => ['Store Code' => 'code', 'Store Name' => 'name', 'Store Description' => 'description', 'Status' => 'is_active'],
            'actions' => self::ACTIVATE,
            'code' => 'ST',
        ],
        'store-orders' => [
            'title' => 'Client Orders', 'heading' => 'Orders Listing', 'singular' => 'Order',
            'fields' => [
                'client' => ['label' => 'Customer Code', 'type' => 'client', 'required' => true, 'column' => 'enquiry_id'],
                'store' => ['label' => 'Store', 'type' => 'parent', 'parent' => 'stores', 'required' => true, 'column' => 'parent_id'],
                'ordered_on' => ['label' => 'Order Date', 'type' => 'date', 'required' => true, 'column' => 'starts_on'],
                'items' => ['label' => 'Ordered Items', 'type' => 'textarea', 'required' => true, 'hint' => 'One item per line.'],
                'items_count' => ['label' => 'Total Items Count', 'type' => 'integer', 'required' => true],
                'total_price' => ['label' => 'Total Price', 'type' => 'number', 'required' => true, 'column' => 'amount'],
                'received_amount' => ['label' => 'Received Amount', 'type' => 'number', 'required' => true, 'max_field' => 'total_price'],
                'payment_type' => ['label' => 'Payment Type', 'type' => 'select', 'options' => 'PAYMENT_TYPES', 'required' => true],
                'order_type' => ['label' => 'Order Type', 'type' => 'select', 'options' => 'ORDER_TYPES', 'required' => true],
                'order_status' => ['label' => 'Order Status', 'type' => 'select', 'options' => 'ORDER_STATUSES', 'required' => true, 'column' => 'status', 'default' => 'Pending'],
                'payment_status' => ['label' => 'Payment Status', 'type' => 'select', 'options' => 'PAYMENT_STATUSES', 'required' => true, 'default' => 'Pending'],
            ],
            'columns' => ['Customer Name' => 'client', 'Order Id' => 'order_id', 'Order Date' => 'starts_on', 'Total Items Count' => 'items_count', 'Total Price' => 'amount', 'Received Amount' => 'received_amount', 'Balance Amount' => 'balance', 'Payment Type' => 'payment_type', 'Order Type' => 'order_type', 'Order Status' => 'status', 'Payment Status' => 'payment_status'],
            'actions' => ['delete' => 'Delete'],
            'filters' => ['period', 'payment_type', 'payment_status', 'status'],
            'summary' => true,
            'csv' => true,
        ],
        'campaigns' => [
            'title' => 'Campaign List', 'heading' => 'Campaign Listing', 'singular' => 'Campaign',
            'fields' => [
                'name' => ['label' => 'Campaign Name', 'type' => 'text', 'required' => true, 'column' => 'name'],
                'description' => ['label' => 'Description', 'type' => 'textarea'],
                'marketing_starts_on' => ['label' => 'Marketing Start Date', 'type' => 'date', 'required' => true],
                'marketing_ends_on' => ['label' => 'Marketing End Date', 'type' => 'date', 'required' => true, 'after' => 'marketing_starts_on'],
                'starts_on' => ['label' => 'Campaign Start Date', 'type' => 'date', 'required' => true, 'column' => 'starts_on'],
                'ends_on' => ['label' => 'Campaign End Date', 'type' => 'date', 'required' => true, 'column' => 'ends_on', 'after' => 'starts_on'],
                'brand' => ['label' => 'Select a Brand', 'type' => 'parent', 'parent' => 'stores', 'required' => true, 'column' => 'parent_id'],
                'branches' => ['label' => 'Select a Fitness Center', 'type' => 'multiselect', 'options' => 'BRANCHES', 'required' => true],
                'terms' => ['label' => 'Terms & Conditions', 'type' => 'textarea', 'required' => true, 'hint' => 'Provided terms & conditions will only apply for campaign.'],
                ...self::ACTIVE_TOGGLE,
            ],
            'columns' => ['Campaign Name' => 'name', 'Start Date' => 'starts_on', 'End Date' => 'ends_on', 'Fitness Center' => 'branches', 'Status' => 'is_active'],
            'actions' => self::ACTIVATE,
            'tabs' => 'dates',
        ],
        'campaign-orders' => [
            'title' => 'Campaign Orders', 'heading' => 'Campaign Order Summary', 'singular' => 'Redemption',
            'fields' => [
                'name' => ['label' => 'Product Redeemed', 'type' => 'text', 'required' => true, 'column' => 'name'],
                'campaign' => ['label' => 'Campaign', 'type' => 'parent', 'parent' => 'campaigns', 'required' => true, 'column' => 'parent_id'],
                'client' => ['label' => 'Customer Code', 'type' => 'client', 'required' => true, 'column' => 'enquiry_id'],
                'redeemed_on' => ['label' => 'Redeemed Date', 'type' => 'date', 'required' => true, 'column' => 'starts_on'],
                'points' => ['label' => 'Redeem Points', 'type' => 'integer', 'required' => true],
                'status' => ['label' => 'Status', 'type' => 'select', 'options' => 'REDEEM_STATUSES', 'required' => true, 'column' => 'status', 'default' => 'Pending'],
            ],
            'columns' => ['Product Redeemed' => 'name', 'Redeemed Date' => 'starts_on', 'Redeem Points' => 'points', 'Customer Name' => 'client', 'Campaign Name' => 'parent', 'Fitness Center' => 'branch', 'Status' => 'status'],
            'actions' => ['delete' => 'Delete'],
        ],
        'whatsapp-campaigns' => [
            'title' => 'WhatsApp Campaigns', 'heading' => 'WhatsApp Campaigns', 'singular' => 'WhatsApp Campaign',
            'fields' => [
                'message_source' => ['label' => 'Message Source', 'type' => 'select', 'options' => 'MESSAGE_SOURCES', 'required' => true, 'column' => 'status'],
                'name' => ['label' => 'Campaign (approved template name)', 'type' => 'text', 'required' => true, 'column' => 'name', 'max' => 120, 'hint' => 'The WhatsApp Cloud API template sent for this source.'],
                'language' => ['label' => 'Template Language', 'type' => 'text', 'required' => true, 'max' => 10, 'default' => 'en_US'],
                'membership_type' => ['label' => 'Membership Type', 'type' => 'select', 'options' => 'MEMBERSHIP_TYPES', 'required' => true, 'default' => 'both'],
                'send_customer_name' => ['label' => 'Customer Name', 'type' => 'boolean', 'default' => true],
                'send_fc_name' => ['label' => 'FC Name', 'type' => 'boolean', 'default' => true],
                'send_membership_name' => ['label' => 'Membership Name', 'type' => 'boolean'],
                'send_bill_url' => ['label' => 'Bill Url', 'type' => 'boolean'],
            ],
            'columns' => ['Message Source' => 'status', 'Campaign' => 'name', 'Membership Type' => 'membership_type', 'Customer Name' => 'send_customer_name', 'FC Name' => 'send_fc_name', 'Membership Name' => 'send_membership_name', 'Bill Url' => 'send_bill_url'],
            'actions' => ['delete' => 'Delete'],
        ],
        'sms-recharges' => [
            'title' => 'Recharge History', 'heading' => 'SMS Recharge History', 'singular' => 'Recharge',
            'fields' => [
                'name' => ['label' => 'Plan Name', 'type' => 'text', 'required' => true, 'column' => 'name'],
                'amount' => ['label' => 'Amount', 'type' => 'number', 'required' => true, 'column' => 'amount'],
                'credits' => ['label' => 'Credits Added', 'type' => 'integer', 'required' => true],
                'balance_after' => ['label' => 'Balance After', 'type' => 'integer'],
                'payment_id' => ['label' => 'Payment ID', 'type' => 'text', 'max' => 100],
                'recharged_on' => ['label' => 'Date', 'type' => 'date', 'required' => true, 'column' => 'starts_on'],
            ],
            'columns' => ['Plan Name' => 'name', 'Amount' => 'amount', 'Credits Added' => 'credits', 'Balance After' => 'balance_after', 'Payment ID' => 'payment_id', 'Date' => 'starts_on'],
            'actions' => ['delete' => 'Delete'],
            'filters' => ['period'],
        ],
    ];

    /**
     * The sidebar groups, in the reference panel's order: group => sub-group => [label, kind, page].
     *
     * @var array<string, array{icon: string, children: array<string, list<array{0: string, 1: string, 2: string}>>}>
     */
    public const array NAVIGATION = [
        'Workouts & Diet' => ['icon' => 'dumbbell', 'children' => [
            'Workout Plans' => [['My Workout Plans', 'workout-plans', 'index']],
            'Diet Plans' => [['My Diet Plans', 'diet-plans', 'index'], ['Verify Diet Food Listing', 'diet-foods', 'index'], ['Verify Diet Recipe Listing', 'client-recipes', 'index'], ['Recipe Listing', 'recipes', 'index']],
            'Exercises' => [['Exercise List', 'exercises', 'index'], ['Audition List', 'auditions', 'index']],
        ]],
        'Community' => ['icon' => 'chat', 'children' => ['' => [['Community', 'community-posts', 'index']]]],
        'Challenges' => ['icon' => 'chart', 'children' => ['' => [['Create Challenge', 'challenges', 'create'], ['Challenge List', 'challenges', 'index'], ['Create Teams', 'challenge-teams', 'create'], ['Team List', 'challenge-teams', 'index']]]],
        'More Options' => ['icon' => 'settings', 'children' => [
            'Wallet Categories' => [['Create Category', 'wallet-categories', 'create'], ['Category List', 'wallet-categories', 'index']],
            'Activity Plans' => [['Create Activity', 'activity-plans', 'create'], ['My Activity Plans', 'activity-plans', 'index'], ['Activity Traffic', 'activity-sessions', 'index'], ['Wallet Register', 'wallet-transactions', 'index']],
            'E-commerce' => [['Create Store', 'stores', 'create'], ['Store List', 'stores', 'index'], ['Client Orders', 'store-orders', 'index']],
            'Campaign' => [['Create Campaign', 'campaigns', 'create'], ['Campaign List', 'campaigns', 'index'], ['Campaign Orders', 'campaign-orders', 'index']],
        ]],
    ];

    /**
     * @return array<string, mixed>
     */
    public static function definition(string $kind): array
    {
        abort_unless(isset(self::KINDS[$kind]), 404);

        return self::KINDS[$kind];
    }

    /**
     * The choices of a select field: a named list of this class, or the given branches for BRANCHES.
     *
     * @param  array<string, mixed>  $field
     * @param  array<int|string, string>  $branches
     * @return array<int|string, string>
     */
    public static function options(array $field, array $branches = []): array
    {
        return match ($field['options'] ?? null) {
            null => [],
            'BRANCHES' => $branches,
            default => constant(self::class.'::'.$field['options']),
        };
    }

    /**
     * The text a list cell shows for an item.
     *
     * @param  array<int|string, string>  $branches
     */
    public static function cell(CatalogItem $item, string $key, array $branches = []): string
    {
        $fields = self::KINDS[$item->kind]['fields'];
        $data = $item->data ?? [];

        return match ($key) {
            'name', 'code' => (string) ($item->{$key} ?? 'N.A.'),
            'status' => (string) (($item->kind === 'whatsapp-campaigns' ? self::MESSAGE_SOURCES : self::POST_STATUSES)[$item->status] ?? $item->status ?? 'N.A.'),
            'is_active' => $item->is_active ? ($item->kind === 'diet-foods' || $item->kind === 'client-recipes' ? 'Yes' : 'Active') : ($item->kind === 'diet-foods' || $item->kind === 'client-recipes' ? 'No' : 'Inactive'),
            'is_public' => $item->is_public ? 'Public' : 'Private',
            'trainer' => (string) ($item->trainer?->name ?? 'N.A.'),
            'client' => (string) ($item->client?->customer_name ?? 'N.A.'),
            'author' => (string) ($item->client?->customer_name ?? $item->branch?->name ?? 'N.A.'),
            'parent' => (string) ($item->parent?->name ?? 'N.A.'),
            'creator' => (string) ($item->creator?->name ?? 'N.A.'),
            'branch' => (string) ($item->branch?->name ?? 'General'),
            'branches' => collect((array) ($data['branches'] ?? []))->map(fn (mixed $id): ?string => $branches[$id] ?? null)->filter()->implode(', ') ?: 'N.A.',
            'starts_on', 'ends_on' => $item->{$key}?->format('d M Y') ?? 'N.A.',
            'created_at' => $item->created_at?->format('d M Y, h:i A') ?? 'N.A.',
            'amount' => $item->amount === null ? 'N.A.' : Number::format((float) $item->amount, 2),
            'balance' => Number::format((float) $item->amount - (float) ($data['received_amount'] ?? 0), 2),
            'order_id' => 'ORD-'.str_pad((string) $item->id, 6, '0', STR_PAD_LEFT),
            'started_at', 'ended_at' => isset($data[$key]) ? date('d M Y, h:i A', (int) strtotime((string) $data[$key])) : 'N.A.',
            'duration' => self::hours($item->parent?->data['duration_hours'] ?? null),
            'consumed' => self::hours(self::consumedHours($data)),
            'image' => $item->image_path ? 'Uploaded' : 'N.A.',
            default => self::dataCell($fields[$key] ?? [], $data[$key] ?? null),
        };
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private static function dataCell(array $field, mixed $value): string
    {
        if (($field['type'] ?? null) === 'boolean') {
            return $value ? 'Yes' : 'No';
        }
        if ($value === null || $value === '') {
            return 'N.A.';
        }
        if (($field['type'] ?? null) === 'select') {
            return (string) (self::options($field)[$value] ?? $value);
        }

        return (string) $value;
    }

    /**
     * Hours between an activity session's start and end.
     *
     * @param  array<string, mixed>  $data
     */
    public static function consumedHours(array $data): ?float
    {
        if (! isset($data['started_at'], $data['ended_at'])) {
            return null;
        }

        return max(0, ((int) strtotime((string) $data['ended_at']) - (int) strtotime((string) $data['started_at'])) / 3600);
    }

    private static function hours(mixed $hours): string
    {
        return is_numeric($hours) ? rtrim(rtrim(number_format((float) $hours, 2), '0'), '.').' hr' : 'N.A.';
    }

    /**
     * What an activity session costs: one-time activities their price, the others their price for each hour used.
     */
    public static function sessionAmount(CatalogItem $activity, ?float $hours): float
    {
        $price = (float) $activity->amount;

        return ($activity->data['is_one_time'] ?? false) ? $price : round($price * ($hours ?? 0), 2);
    }
}
