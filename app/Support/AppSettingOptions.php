<?php

namespace App\Support;

class AppSettingOptions
{
    public const array PAGES = ['permissions' => 'App Permission Basic Information', 'social' => 'Social Media And Video Link Basic Information', 'measurements' => 'Measurement Settings'];

    public const array KINDS = ['services' => ['Service', 'Service Listing'], 'gallery' => ['Gallery', 'Gallery Listing'], 'actions' => ['Action Item', 'Action Items Listing'], 'quick-actions' => ['Quick Action Item', 'Quick Action Items Listing'], 'banners' => ['Banner', 'Banners Listing']];

    public const array AUDIENCES = ['Both' => 'Both (Paid/Free)', 'Paid' => 'Paid Users', 'Free' => 'Free Users', 'active_pt' => 'Active PT or Personalised Plan Clients', 'active_gt' => 'Clients with Active general plan but no personalised plans', 'all_expired' => 'Clients with All Expired plans'];

    public const array SOCIAL = ['facebook_link' => ['label' => 'Facebook Link', 'type' => 'url'], 'instagram_link' => ['label' => 'Instagram Link', 'type' => 'url'], 'twitter_link' => ['label' => 'Twitter Link', 'type' => 'url'], 'youtube_link' => ['label' => 'YouTube Link', 'type' => 'url'], 'video_link' => ['label' => 'Video Link', 'type' => 'url'], 'linkedin_link' => ['label' => 'LinkedIn Link', 'type' => 'url'], 'whatsapp_number' => ['label' => 'Whatsapp Number', 'type' => 'tel']];

    /** @return array<string, array<string, mixed>> */
    public static function fields(string $page): array
    {
        abort_unless(isset(self::PAGES[$page]), 404);

        return match ($page) {
            'permissions' => self::PERMISSIONS,
            'social' => self::SOCIAL,
            default => [],
        };
    }

    public const array PERMISSIONS = [
        'is_online_training' => [
            'label' => 'Enable Online Training Permission',
            'type' => 'boolean',
        ],
        'allow_workout' => [
            'label' => 'Enable Workout Analysis',
            'type' => 'boolean',
            'default' => true,
        ],
        'is_allow_cardio' => [
            'label' => 'Enable Cardio Analysis',
            'type' => 'boolean',
        ],
        'volume' => [
            'label' => 'Enable Volume Graph',
            'type' => 'boolean',
            'default' => true,
        ],
        'is_allow_PT' => [
            'label' => 'Enable Personal Training',
            'type' => 'boolean',
            'default' => true,
        ],
        'is_QR_Tab_Allowed' => [
            'label' => 'Enable QR Code',
            'type' => 'boolean',
            'default' => true,
        ],
        'is_Diet_PlanAllowed' => [
            'label' => 'Enable Diet Plan',
            'type' => 'boolean',
            'default' => true,
        ],
        'is_woplan_allowed' => [
            'label' => 'Enable Workout Plan',
            'type' => 'boolean',
            'default' => true,
        ],
        'can_view_parq_form' => [
            'label' => 'Enable PAR-Q Form',
            'hint' => 'Includes clients medical condition which helps trainer to take into consideration during training',
            'type' => 'boolean',
            'default' => true,
        ],
        'allow_recipes' => [
            'label' => 'Enable Recipe',
            'type' => 'boolean',
            'default' => true,
        ],
        'is_show_batchInfo' => [
            'label' => 'Enable Batch Information',
            'type' => 'boolean',
        ],
        'show_appointment' => [
            'label' => 'Enable Appointments',
            'type' => 'boolean',
        ],
        'live_gym_traffic' => [
            'label' => 'Gym Live Traffic',
            'type' => 'boolean',
            'default' => true,
        ],
        'show_diary' => [
            'label' => 'Show Diary',
            'type' => 'boolean',
        ],
        'show_diary_video' => [
            'label' => 'Show Diary Video',
            'type' => 'boolean',
        ],
        'trainer_prefix_name' => [
            'label' => 'Trainer Prefix Name',
            'type' => 'text',
            'placeholder' => 'Trainer Prefix Like - TT',
        ],
        'customer_prefix_name' => [
            'label' => 'Customer Prefix Name',
            'type' => 'text',
            'placeholder' => 'Customer Prefix Like - YDL',
        ],
        'fc_allow_freeze_memberships' => [
            'label' => 'Enable Freezing Of Memberships',
            'type' => 'boolean',
        ],
        'can_add_food' => [
            'label' => 'Allow clients to add their food in diet plan?',
            'type' => 'boolean',
            'default' => true,
        ],
        'prefered_food_type' => [
            'label' => 'Preferred Food Type',
            'type' => 'select',
            'options' => [
                'ALL' => 'All',
                'VEG' => 'Vegetarian',
                'NON_VEG' => 'Non-Vegetarian',
            ],
            'hint' => 'Note: Changing this preference only affects food listings and search results. Existing diet plans, including plans already assigned to clients, will remain unchanged.',
        ],
        'can_edit_meal' => [
            'label' => 'Allow clients to edit meals in diet plan?',
            'type' => 'boolean',
            'default' => true,
        ],
        'show_calories_breakdown' => [
            'label' => 'Show Calories breakdown/Info to clients in diet plan?',
            'type' => 'boolean',
            'default' => true,
        ],
        'can_book_appointment' => [
            'label' => 'show book Appoinment button in trainer Profile?',
            'type' => 'boolean',
            'default' => true,
        ],
        'can_trainer_call' => [
            'label' => 'show Call Button in trainer Profile?',
            'type' => 'boolean',
        ],
        'can_whatsapp_trainer' => [
            'label' => 'show Whatsapp Button in trainer Profile?',
            'type' => 'boolean',
        ],
        'can_refer_friend' => [
            'label' => 'Show Refer Friends Card',
            'type' => 'boolean',
        ],
        'ecommerce_banner_upload' => [
            'label' => 'Upload Ecommerce Banner',
            'type' => 'file',
        ],
        'can_sign_up' => [
            'label' => 'Can Sign Up',
            'type' => 'boolean',
            'default' => true,
        ],
        'show_browse_planoption' => [
            'label' => 'Show Browse Plan Option?',
            'type' => 'boolean',
            'default' => true,
        ],
        'show_slot_datewise_orderhistory' => [
            'label' => 'Show Slot DateWise Order History?',
            'type' => 'boolean',
        ],
        'cartnote_address_support' => [
            'label' => 'Cart Note And Address Support To Buy Subscription?',
            'type' => 'boolean',
        ],
        'show_subscription_price' => [
            'label' => 'Show Subscription Total Price?',
            'type' => 'boolean',
            'default' => true,
        ],
        'fc_allow_link_external_check_in' => [
            'label' => 'External Link Check In From Customer App',
            'type' => 'boolean',
        ],
        'show_challenge_player' => [
            'label' => 'Show Challenge Player Of The Day?',
            'type' => 'boolean',
        ],
        'hide_pincode' => [
            'label' => 'Hide Pincode?',
            'type' => 'boolean',
        ],
        'is_reference_code_compulsory' => [
            'label' => 'Is Reference Code Compulsory ?',
            'type' => 'boolean',
        ],
        'whatsapp_link_url' => [
            'label' => 'Enter Your Referral Code URL',
            'type' => 'url',
            'placeholder' => 'https://api.whatsapp ...',
        ],
        'allow_ecommerce' => [
            'label' => 'Allow Ecommerce in Customer App?',
            'type' => 'boolean',
        ],
        'navigate_to_services_page' => [
            'label' => 'Open the Services Listing Page when the Book My Class button is clicked in the Customer App?',
            'hint' => 'Go to the Service Listing Page to manage and control services.',
            'type' => 'boolean',
        ],
        'is_signup_on_boarding_flow' => [
            'label' => 'Signup Onboarding Flow?',
            'type' => 'boolean',
            'default' => true,
        ],
        'allow_recipe' => [
            'label' => 'Show Recipes on Home Page?',
            'type' => 'boolean',
            'default' => true,
        ],
        'is_glucose_tracker_on' => [
            'label' => 'Glucose Tracker?',
            'type' => 'boolean',
        ],
        'allow_ydl_articles' => [
            'label' => 'Articles Section?',
            'type' => 'boolean',
            'default' => true,
        ],
        'show_class' => [
            'label' => 'Show Classes?',
            'type' => 'boolean',
        ],
        'is_habit_tracker_on' => [
            'label' => 'Habit Tracker?',
            'type' => 'boolean',
            'default' => true,
        ],
        'show_membership_plans' => [
            'label' => 'Show Membership Plans?',
            'type' => 'boolean',
        ],
        'is_attendance_report_visible' => [
            'label' => 'Show Attendence Report screen in Customer App in Menu?',
            'type' => 'boolean',
        ],
        'allow_expired_checkin' => [
            'label' => 'Allow Expired Members to Check-in/Check Out?',
            'type' => 'boolean',
        ],
        'show_terms_and_condition' => [
            'label' => 'Show Terms And Condition in Customer App (After Login)?',
            'type' => 'boolean',
        ],
        'show_my_subscriptions' => [
            'label' => 'Show My Subscriptions?',
            'type' => 'boolean',
        ],
        'can_set_goal' => [
            'label' => 'Can Set Goal?',
            'type' => 'boolean',
            'default' => true,
        ],
        'show_diet_pdf' => [
            'label' => 'Show Diet PDF in Customer App?',
            'type' => 'boolean',
        ],
        'show_workout_pdf' => [
            'label' => 'Show Workout PDF in Customer App?',
            'type' => 'boolean',
        ],
        'can_change_diet_plan' => [
            'label' => 'Can Change Diet Plan?',
            'type' => 'boolean',
        ],
        'can_change_workout_plan' => [
            'label' => 'Can Change Workout Plan?',
            'type' => 'boolean',
        ],
        'show_diet_plan_history' => [
            'label' => 'Show diet plan history to clients on app inside the diet tracking feature?',
            'type' => 'boolean',
        ],
        'show_other_home_page' => [
            'label' => 'Enable Minimalistic HomePage UI',
            'hint' => 'It will show only banners, action item buttons, challenges and coupons feature',
            'type' => 'boolean',
        ],
        'can_see_payment_details' => [
            'label' => 'Can Client See Payment Details of Coach inside coach profile?',
            'type' => 'boolean',
            'default' => true,
        ],
        'show_subscription_payment_details' => [
            'label' => 'Can client see payment and subscription details of a particular subscription in My Subscriptions?',
            'type' => 'boolean',
        ],
        'show_diet_upcoming_plans' => [
            'label' => 'Show diet plans scheduled for future to clients on app inside the diet tracking feature?',
            'type' => 'boolean',
        ],
        'show_membership_plans_prices' => [
            'label' => 'Show Membership Plan Prices to clients on App?',
            'type' => 'boolean',
            'default' => true,
        ],
        'show_subscription_plans_prices' => [
            'label' => 'Show Subscription price [amount paid] to clients in My Subscriptions section of app?',
            'type' => 'boolean',
            'default' => true,
        ],
        'is_wellness_coach' => [
            'label' => 'Is Wellness Coach?',
            'hint' => 'Recommended for wellness coaches only as this will disable the workout checkout flow on the app',
            'type' => 'boolean',
        ],
        'custom_screen_banner_upload' => [
            'label' => 'Upload Custom Screen Banner',
            'type' => 'file',
        ],
        'privacy_url' => [
            'label' => 'Privacy Policy URL',
            'type' => 'url',
            'placeholder' => 'https://example.com/privacy-policy',
            'group' => 'terms',
        ],
        'terms_url' => [
            'label' => 'Terms & Conditions URL',
            'type' => 'url',
            'placeholder' => 'https://example.com/terms-conditions',
            'group' => 'terms',
        ],
        'terms_message' => [
            'label' => 'Terms Message (HTML)',
            'type' => 'textarea',
            'group' => 'terms',
            'hint' => 'Important: Do not enter the following illegal characters in the text box: < , > , & , " , \' , ₹ or any other currency symbol, emoji, or any other non-ASCII characters.',
        ],
    ];

    /** The first measurement listed under Additional Details in the app; the order numbers restart from it. */
    public const string ADDITIONAL_MEASUREMENTS_FROM = 'knees';

    /** The first measurement that is switched off until the gym enables it; every later one is off as well. */
    public const string MEASUREMENTS_OFF_FROM = 'trunk_fat';

    public const array MEASUREMENTS = [
        'height' => 'Height',
        'weight_kg' => 'Weight',
        'resting_heart_rate' => 'Heart Rate',
        'general_body_fat' => 'Body Fat',
        'blood_presure' => 'Blood Pressure',
        'bmi' => 'BMI',
        'bmr' => 'BMR',
        'visceral_fat' => 'Visceral Fat',
        'sub_cutaneous_fat' => 'Subcutaneous Fat',
        'body_metabolic_age' => 'Body Metabolic Age',
        'muscle_mass' => 'Muscle Mass',
        'knees' => 'Knees',
        'calves' => 'Calves',
        'upper_arm' => 'Upper Arm',
        'forearm' => 'Forearm',
        'neck' => 'Neck',
        'shoulder' => 'Shoulder',
        'upper_abdomen' => 'Upper Abdomen (Belly)',
        'lower_abdomen' => 'Lower Abdomen (Belly)',
        'wrist' => 'Wrist',
        'bust' => 'Bust',
        'chest' => 'Chest',
        'waist' => 'Waist',
        'hips' => 'Hips',
        'midway' => 'Midway',
        'thighs' => 'Thighs',
        'deviation_note' => 'Deviation Note',
        'image' => 'Image',
        'image_two' => 'Image Two',
        'image_three' => 'Image Three',
        'trunk_fat' => 'Trunk Fat',
        'fat_free_weight' => 'Fat Free weight',
        'protein_bar' => 'Protein',
        'trunk_muscle_mass' => 'Trunk Muscle Mass',
        'left_arm_muscle_mass' => 'Left Arm Muscle Mass',
        'left_leg_fat' => 'Left Leg Fat',
        'bone_mass' => 'Bone Mass',
        'body_water' => 'Body Water',
        'right_arm_fat' => 'Right Arm Fat',
        'right_arm_muscle_mass' => 'Right Arm Muscle Mass',
        'right_leg_fat' => 'Right Leg Fat',
        'left_leg_muscle_mass' => 'Left Leg muscle mass',
        'skeletal_muscle' => 'Skeletal Muscle',
        'upper_arm_left' => 'Upper Arm Left (Bicep)',
        'upper_arm_right' => 'Upper Arm Right (Bicep)',
        'forearm_left' => 'Forearm Left',
        'forearm_right' => 'Forearm Right',
        'under_bust' => 'Under Bust',
        'upper_waist' => 'Upper Waist',
        'lower_waist' => 'Lower Waist',
        'abdomen' => 'Abdomen',
        'rib_cage' => 'Rib Cage',
        'back_width' => 'Back Width (Shoulder)',
        'glutes' => 'Glutes (Hips)',
        'love_handles' => 'Love Handles',
        'mid_thigh_left' => 'Mid Thigh Left',
        'mid_thigh_right' => 'Mid Thigh Right',
        'face' => 'Face',
        'jawline' => 'Jawline',
        'wrist_left' => 'Left Wrist',
        'wrist_right' => 'Right Wrist',
        'thigh_left' => 'Left Thigh',
        'thigh_right' => 'Right Thigh',
        'knee_left' => 'Left Knee',
        'knee_right' => 'Right Knee',
        'calf_left' => 'Left Calf',
        'calf_right' => 'Right Calf',
        'ankle_left' => 'Left Ankle',
        'ankle_right' => 'Right Ankle',
        'resting_metabolism' => 'Resting Metabolism',
        'subcut_fat_trunk' => 'Subcutaneous Fat (Trunk)',
        'subcut_fat_arms' => 'Subcutaneous Fat (Arms)',
        'subcut_fat_legs' => 'Subcutaneous Fat (Legs)',
        'skele_muscle_body' => 'Skeletal Muscle % (Whole Body)',
        'skele_muscle_trunk' => 'Skeletal Muscle % (Trunk)',
        'skele_muscle_arms' => 'Skeletal Muscle % (Arms)',
        'skele_muscle_legs' => 'Skeletal Muscle % (Legs)',
        'left_lower_thigh' => 'Left Lower Thigh',
        'right_lower_thigh' => 'Right Lower Thigh',
        'abs_upper' => 'Abs Upper',
        'abs_mid' => 'Abs Mid',
        'abs_lower' => 'Abs Lower',
    ];

    public const array LINKS = [
        'ABOUT_US' => 'About Us',
        'ADD_DIARY' => 'Add diary/notes',
        'ADD_MEASUREMENT' => 'Add measurement',
        'ADD_POST' => 'Add post in community',
        'APPOINTMENTS' => 'Appointment Screen',
        'ARTICLES_SCREEN' => 'Articles Screen',
        'TOTAL_CHECKINS' => 'Checkins or Attendance Calendar',
        'CHALLENGE_LIST' => 'Challenges List',
        'TRAINER_PROFILE' => 'Coach Profile, Trainer Profile, Dietician/Nutritonist profile',
        'COMMUNITY_TAB' => 'Community homepage',
        'BROWSE_CLASSES' => 'Classes Listing',
        'TRAINERS_LIST' => 'Coaches or Trainers or Dieiticians Listing',
        'PT_TAB' => 'Coach Tab or PT Details Tab or Sessions Tab',
        'CONTACT' => 'Contact us',
        'CUSTOM_CLIENT_FORM' => 'Custom Client Form with History',
        'CUSTOM_SCREEN' => 'Custom Screen',
        'DIARY_LISTING' => 'Diary list',
        'DIET_ANALYSIS' => 'Diet Analysis',
        'EXERCISE_VOLUME_GRAPHS' => 'Exercise Analysis',
        'EXTERNAL_WEB' => 'External Web link (redirects user to external web browser or app)',
        'FEEDBACK' => 'Feedback',
        'VIEW_PARQ_FORM' => 'Fitness form, health form, PARQ form',
        'FITNESS_NOTICES' => 'Fitness Center Notices',
        'FITNESS_RULES' => 'Fitness Center Rules',
        'FITNESS_TOOLS' => 'Fitness tools',
        'FREE_DIET' => 'Free Diet Plans List',
        'FREE_TRIAL' => 'Free Trial (Generates a followup on dashboard once user clicks on this banner/button)',
        'FREE_WORKOUT' => 'Free Workout Plans List',
        'GIVE_REFERRAL' => 'Give Referral or Add Reference',
        'HYDRATION' => 'Hydration, water tracker',
        'TRAFFIC' => 'Live Traffic',
        'LOG_WEIGHT' => 'Log Weight',
        'SUBSCRIPTIONS' => 'Membership plans',
        'MEASUREMENT_LIST' => 'Measurements Logs',
        'MY_COUPONS' => 'My Coupons Listing (Coupon Distribution, JioCoupons)',
        'DIET_PLAN' => 'My Diet Plan',
        'PROFILE' => 'My Profile screen',
        'MY_SUBSCRIPTIONS' => 'My subscriptions',
        'WORKOUT_PLAN' => 'My Workout Plan',
        'OWN_PROGRAM_LIST' => 'Program List',
        'POSTURE_REMINDER' => 'Posture Reminder',
        'RECIPE_DETAILS' => 'Recipe details screen',
        'RECIPE_LIST' => 'Recipes Listing',
        'RESTARTAPP' => 'Restart App',
        'SLEEP_TRACKER' => 'Sleep Tracker',
        'STEPS' => 'Steps Tracker',
        'TRACK_WORKOUT' => 'Track Workout',
        'TRANSFORMATIONS' => 'Transformations Listing',
        'VIDEO' => 'Video Player',
        'WEB' => 'Web page (opens site within the app)',
        'WORKOUT_ANALYSIS' => 'Workout Analysis',
        'WORKOUT_DIET_OPTIONS' => 'Workout And Diet Options',
    ];

    public const array ICONS = [
        'wk.png' => 'Free Workout',
        'claim_free_course.png' => 'Claim Free Course',
        'browse_plan.png' => 'Browse Plans',
        'req_free_class.png' => 'Free Class',
        'buy_course.png' => 'Buy Courses',
        'group33.png' => 'Recipes',
        'diet.png' => 'Track Your Diet',
        'message.png' => 'Message',
        'WhatsApp.png' => 'WhatsApp',
        'pt.png' => 'Personal Trainer',
        'medicine.png' => 'Medicine',
        'lab_icon.png' => 'Laboratory',
        'fb.png' => 'Facebook',
        'Insta.png' => 'Instagram',
        'Search.png' => 'Search',
        'contact.png' => 'Contact Us',
        'website.png' => 'Website',
        'transformation.png' => 'Body Transformation',
        'products_icon.png' => 'Products Icon',
        'pt_trial.png' => 'PT Trial',
        'book_classes.png' => 'Book Classes',
        'books.png' => 'Books',
        'calendar.png' => 'Calendar',
        'credit_card.png' => 'Credit Card',
        'linkedin.png' => 'Linkedin',
        'measurement.png' => 'Measurement',
        'measuretape.png' => 'Measure Tape',
        'money.png' => 'Money',
        'our_blogs.png' => 'Our Blogs',
        'posture_reminder.png' => 'Posture Reminder',
        'refer_friend.png' => 'Refer your friend',
        'track_workout.png' => 'Track Workout',
        'water_bottle.png' => 'Water Bottle',
        'weight_machine.png' => 'Weight Machine',
        'live_traffic.png' => 'Live Traffic',
        'myprofile.png' => 'My Profile',
        'mydietplan.png' => 'My Diet Plan',
        'mycoupons.png' => 'My Coupons',
    ];

    public const array QUICK_ICONS = [
        'wk.png' => 'Free Workout',
        'claim_free_course.png' => 'Claim Free Course',
        'browse_plan.png' => 'Browse Plans',
        'req_free_class.png' => 'Free Class',
        'buy_course.png' => 'Buy Courses',
        'group33.png' => 'Recipes',
        'diet.png' => 'Track Your Diet',
        'message.png' => 'Message',
        'WhatsApp.png' => 'WhatsApp',
        'pt.png' => 'Personal Trainer',
        'medicine.png' => 'Medicine',
        'lab_icon.png' => 'Laboratory',
        'fb.png' => 'Facebook',
        'Insta.png' => 'Instagram',
        'Search.png' => 'Search',
        'contact.png' => 'Contact Us',
        'website.png' => 'Website',
        'transformation.png' => 'Body Transformation',
        'products_icon.png' => 'Products Icon',
        'myprofile.png' => 'My Profile',
        'mydietplan.png' => 'My Diet Plan',
        'mycoupons.png' => 'My Coupons',
    ];

    public const array CATEGORIES = [
        'Sponsored' => 'Sponsored',
        'Top Sponsored' => 'Top Sponsored',
        'Custom Screen' => 'Custom Screen',
        'Custom Screen 1' => 'Custom Screen 1',
        'Custom Screen 2' => 'Custom Screen 2',
        'Custom Screen 3' => 'Custom Screen 3',
        'Custom Screen 4' => 'Custom Screen 4',
        'Custom Screen 5' => 'Custom Screen 5',
        'Custom Screen 6' => 'Custom Screen 6',
        'Custom Screen 7' => 'Custom Screen 7',
        'Custom Screen 8' => 'Custom Screen 8',
        'Custom Screen 9' => 'Custom Screen 9',
        'Custom Screen 10' => 'Custom Screen 10',
    ];
}
