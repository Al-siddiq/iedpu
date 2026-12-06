<?php
declare(strict_types=1);
namespace App\Modules\Membership;
final class RegistrationFieldCatalogue {
 // Label, type, maximum length, structural requirement, optional consent.
 public const FIELDS=[
 'first_name'=>['First name','text',100,true,null],
 'middle_name'=>['Middle name','text',100,false,null],
 'last_name'=>['Last name','text',100,true,null],
 'other_names'=>['Other names','text',150,false,null],
 'gender'=>['Gender','text',20,false,null],
 'date_of_birth'=>['Date of birth','date',0,false,null],
 'phone'=>['Telephone number','phone',190,false,null],
 'email'=>['Email address','email',190,false,null],
 'ancestral_area_id'=>['Ancestral area','ancestral_area',0,false,null],
 'ancestry_details'=>['Ancestral details','text',2000,false,null],
 'current_residence_country'=>['Country of residence','text',100,false,null],
 'current_residence_state_id'=>['State/FCT of residence','state',0,false,null],
 'current_residence_lga'=>['LGA of residence','text',160,false,null],
 'current_residence_city'=>['Town/community','text',160,false,null],
 'current_residence_address'=>['Residence address','text',500,false,null],
 'relationship_to_iedpu'=>['Existing relationship to IEDPU','text',120,false,null],
 'branch_id'=>['Existing IEDPU branch','branch',0,true,null],
 'existing_member_confirmation'=>['Confirm existing IEDPU membership','confirmation',0,true,null],
 'official_position'=>['Declared official position (if applicable)','text',150,false,null],
 'education_level'=>['Education level','text',120,false,'professional_profile'],
 'occupation'=>['Occupation','text',160,false,'professional_profile'],
 'profession'=>['Profession','text',160,false,'professional_profile'],
 'professional_details'=>['Professional details','text',2000,false,'professional_profile']
 ];
 public static function display():array {
 $out=[];foreach(self::FIELDS as $key=>[$label,$type,$max,$required,$consent])$out[]=['field_code'=>$key,'field_label'=>$label,'data_type'=>$type,'max_length'=>$max,'mandatory'=>$required,'optional_consent_type'=>$consent];return $out;
 }
}
