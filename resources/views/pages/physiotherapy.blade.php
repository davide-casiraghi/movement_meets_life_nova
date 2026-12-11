@extends('layouts.app')

@section('title')@lang('static_pages.physiotherapy.meta_title')@endsection
@section('description'){{ __('static_pages.physiotherapy.meta_description') }}@endsection

@section('content')

    <div class="max-w-2xl mx-auto px-8 lg:px-0 mb-10 md:mt-6">

        {{--<div class="leading-6 pt-6 pb-8 text-black">
            <h1 class="sm:text-3xl md:text-5xl border-solid box-border font-extrabold text-3xl m-0 text-gray-900 tracking-tight mb-2">
                Treatments - Ilan Lev Method
            </h1>
        </div>--}}

        @include('partials.pages.physiotherapy.intro')

        {{--
                <div class="">
                    In April 2019 I've completed the first Ilan Lev Method training program in Europe and I'm a certified practitioner.
                    <br>
                    I give private treatments in Ljubljana, Slovenia at <a href="http://www.visja-vibracija.si/" class="textLink">Višja Vibracija</a>.
        </div>
--}}

    </div>


    {{--@include('partials.pages.treatments.big_feedbacks')--}}

    {{--@include('partials.pages.treatments.video_ilm_official')--}}

    @include('partials.pages.physiotherapy.therapeutic_treatments.manual_theraphy')
    
    @include('partials.pages.physiotherapy.therapeutic_treatments.therapeutic_exercise')   

    @include('partials.pages.physiotherapy.therapeutic_treatments.massages') 
    
    @include('partials.pages.physiotherapy.therapeutic_treatments.home_based_physiotherapy')   

    {{-- What is the treatment about --}}
    {{--@include('partials.pages.treatments.features')--}}


    

    {{--@include('partials.pages.treatments.benefits')--}}

    @include('partials.pages.treatments.cta')

    {{-- FAQs - Bodywork --}}
    @include('partials.pages.treatments.faq_two_columns', [
          'left' => [
              1 => [
                'question' => __('static_pages.physiotherapy.faq_physio.how_much_physio'),            
                'answer' =>  __('static_pages.physiotherapy.faq_physio.how_much_physio_answer'),
              ],
              2 => [
                'question' => __('static_pages.physiotherapy.faq_physio.physio_duration'),
                'answer' =>  __('static_pages.physiotherapy.faq_physio.physio_duration_answer'),
              ],
              3 => [
                'question' => __('static_pages.physiotherapy.faq_physio.physio_timetable'),
                'answer' =>  __('static_pages.physiotherapy.faq_physio.physio_timetable_answer'),
              ],
              4 => [
                'question' => __('static_pages.physiotherapy.faq_physio.physio_tax_deductible'),
                'answer' =>  __('static_pages.physiotherapy.faq_physio.physio_tax_deductible_answer'),
              ],
            ],
          'right' => [
              1 => [
                'question' => __('static_pages.physiotherapy.faq_physio.physio_at_home_cost_time'),
                'answer' =>  __('static_pages.physiotherapy.faq_physio.physio_at_home_cost_time_answer'),
              ],
              2 => [
                'question' => __('static_pages.physiotherapy.faq_physio.physio_at_home_space'),
                'answer' =>  __('static_pages.physiotherapy.faq_physio.physio_at_home_space_answer'),
              ],
              3 => [
                'question' => __('static_pages.physiotherapy.faq_physio.physio_at_home_where'),
                'answer' =>  __('static_pages.physiotherapy.faq_physio.physio_at_home_where_answer'),
              ],
            ],
      ])

    @include('partials.blog_carousel')

@endsection
