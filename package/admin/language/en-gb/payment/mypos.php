<?php
// Heading
$_['heading_title']          = 'myPOS';

// Text
$_['text_extension']         = 'Extensions';
$_['text_success']           = 'Success: You have changed myPOS!';
$_['text_edit']              = 'Card and IRIS payments';
$_['text_test']              = 'Test: the test store of myPOS, no money moves';
$_['text_live']              = 'Live: real payments';
$_['text_card']              = 'Cards';
$_['text_card_iris']         = 'Cards and IRIS';
$_['text_iris']              = 'IRIS only';
$_['text_all']               = 'Everything your myPOS account has';
$_['text_all_zones']         = 'All zones';
$_['text_no_change']         = 'No change';
$_['text_no_payments']       = 'The customer has not gone to myPOS.';
$_['text_test_short']        = 'Test';
$_['text_status_new']        = 'Not paid';
$_['text_status_paid']       = 'Paid';
$_['text_status_reversed']   = 'Cancelled by myPOS';
$_['text_status_refunded']   = 'Refunded';
$_['text_refund_done']       = 'Refunded:';
$_['text_refunded']          = '%s went back to the customer with myPOS.';
$_['text_confirm_refund']    = 'Give %s back to the customer? This cannot be undone.';
$_['text_answer']            = 'myPOS says: %s';

// Tab
$_['tab_general']            = 'myPOS';
$_['tab_checkout']           = 'Checkout';
$_['tab_order']              = 'Orders';

// Column
$_['column_reference']       = 'Payment';
$_['column_status']          = 'Status';
$_['column_amount']          = 'Amount';
$_['column_date_added']      = 'Date';
$_['column_action']          = 'Action';

// Entry
$_['entry_status']           = 'Status';
$_['entry_mode']             = 'Mode';
$_['entry_pack']             = 'Configuration pack';
$_['entry_method']           = 'Payment methods';
$_['entry_name']             = 'Name in the checkout (%s)';
$_['entry_currency']         = 'Currencies';
$_['entry_geo_zone_id']      = 'Geo zone';
$_['entry_sort_order']       = 'Sort order';
$_['entry_order_status_id']  = 'After a payment';
$_['entry_failed_status_id'] = 'When myPOS cancels a payment';
$_['entry_refund_status_id'] = 'After a full refund';

// Help
$_['help_pack']              = 'In your myPOS account: Online > your store > Integration. Make a key pair and copy its configuration pack here. Test mode does not need one.';
$_['help_method']            = 'IRIS is for customers of Greek banks. It must be turned on in your myPOS account too.';
$_['help_name']              = 'Leave it empty for a name such as "Card or IRIS".';
$_['help_currency']          = 'The currencies of your myPOS account, such as EUR. With another currency the method does not show.';

// Button
$_['button_refund']          = 'Refund';
$_['button_check']           = 'Ask myPOS';

// Error
$_['error_permission']       = 'Warning: You do not have permission to change myPOS!';
$_['error_warning']          = 'Warning: Please check the form carefully for errors!';
$_['error_pack']             = 'This configuration pack cannot be used. Copy all of it, from your myPOS account.';
$_['error_https']            = 'myPOS needs a shop with https.';
$_['error_payment']          = 'This payment cannot be refunded!';
$_['error_amount']           = 'Enter an amount up to what is left of the payment!';
$_['error_unclear']          = 'myPOS gave no clear answer. Look in your myPOS account before you try again: the refund may have gone through.';
