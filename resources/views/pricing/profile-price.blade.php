@include('pricing.price',['quote'=>session('pricing.quotes.'.(is_array($driver)?$driver['id']:$driver->id).'.quote')])
